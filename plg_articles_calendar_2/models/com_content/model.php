<?php
/**
 * @package     Articles Calendar 2
 * @version     1.0.0
 * @author      Andrey Miasoedov in collaboration with Istopan
 * @license     GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Registry\Registry;

class ArticlesCalendar2ModelCalendar extends ListModel
{
    public $input;
    public $module_id;
    public $module_helper;
    public $module_params;
    public $limit = 10;
    public $limitstart = 0;
    public $total_items = 0;
    public $search_query = '';
    public $query = '';
    public $valid_module = false;

    public function __construct($config = [])
    {
        parent::__construct($config);

        $app = Factory::getApplication();
        $this->input = $app->getInput();
        require_once JPATH_SITE . '/modules/mod_articles_calendar_2/helper.php';

        $this->module_id = $this->input->getInt('moduleId');
        $this->module_helper = new modArticlesCalendar2Helper();
        $this->module_params = $this->module_helper->getModuleParams($this->module_id);
        $this->valid_module = $this->module_id > 0 && is_object($this->module_params) && count(get_object_vars($this->module_params)) > 0;
        $this->limit = min(100, max(1, $this->input->getInt('limit', 10)));
        $this->limitstart = max(0, $this->input->getInt('page-start', 0));

        if ($this->param('savesearch', 0)) {
            $this->saveSearchSession();
        }

        $this->search_query = $this->getSearchQuery();
        $this->total_items = (int) $this->getItems(true);
    }

    private function param(string $name, $default = null)
    {
        return (is_object($this->module_params) && property_exists($this->module_params, $name)) ? $this->module_params->{$name} : $default;
    }

    private function normaliseDate(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $value, $matches)) {
            return $matches[1];
        }

        try {
            return (new DateTimeImmutable($value))->format('Y-m-d');
        } catch (Exception $e) {
            return null;
        }
    }

    private function siteTimezone(): DateTimeZone
    {
        try {
            return new DateTimeZone((string) Factory::getConfig()->get('offset', 'UTC'));
        } catch (Exception $e) {
            return new DateTimeZone('UTC');
        }
    }

    private function localDateToUtc(string $date, string $time = '00:00:00'): string
    {
        return (new DateTimeImmutable($date . ' ' . $time, $this->siteTimezone()))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    private function fieldValueToLocalDate(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        try {
            return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
                ->setTimezone($this->siteTimezone())
                ->format('Y-m-d');
        } catch (Exception $e) {
            return $this->normaliseDate($value);
        }
    }

    private function appendBaseArticleFilters(string &$query): void
    {
        $db = Factory::getDbo();

        $query .= ' WHERE i.state = 1';

        if (!$this->valid_module) {
            $query .= ' AND i.id = 0';
            return;
        }

        $time = new DateTime('now', $this->siteTimezone());
        $time = $db->quote($time->format('Y-m-d H:i:s'));
        $query .= " AND i.publish_up <= {$time} AND (i.publish_down > {$time} OR i.publish_down = '0000-00-00 00:00:00' OR ISNULL(i.publish_down))";

        switch ((string) $this->param('include_featured', '')) {
            case 'First':
                $this->module_params->ordering_default = 'featured';
                break;
            case 'Only':
                $query .= ' AND i.featured = 1';
                break;
            case 'No':
                $query .= ' AND i.featured = 0';
                break;
        }

        $module_params_native = $this->module_helper->getModuleParams($this->module_id, true);
        $category_restriction = preg_split('/\R/', (string) $module_params_native->get('restcat', ''), -1, PREG_SPLIT_NO_EMPTY);
        $category_restriction = array_values(array_filter(array_map('intval', (array) $category_restriction)));
        if (count($category_restriction)) {
            $query .= ' AND i.catid IN (' . implode(',', $category_restriction) . ')';
        }

        $language = Factory::getLanguage();
        $currentLang = $db->quote($language->getTag());
        $query .= ' AND i.language IN (' . $db->quote('*') . ', ' . $currentLang . ')';
    }

    public function getDateCounters(string $dateField, int $year, int $month): array
    {
        $db = Factory::getDbo();
        $dateField = preg_replace('/[^a-zA-Z0-9_]/', '', $dateField);

        if ($year < 1900 || $year > 3000 || $month < 1 || $month > 12) {
            return [];
        }

        $monthStart = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = (new DateTimeImmutable($monthStart))->modify('first day of next month')->format('Y-m-d');

        if ($dateField === 'publish_up') {
            $dateColumn = 'i.publish_up';
        } elseif ($dateField === 'created') {
            $dateColumn = 'i.created';
        } elseif (preg_match('/^field([0-9]+)$/', $dateField, $matches)) {
            $fieldId = (int) $matches[1];
            $utcStart = $this->localDateToUtc($monthStart);
            $utcEnd = $this->localDateToUtc($nextMonth);

            $query = 'SELECT DISTINCT i.id, fv.value AS field_value';
            $query .= ' FROM #__content AS i';
            $query .= ' INNER JOIN #__fields_values AS fv ON fv.item_id = i.id AND fv.field_id = ' . $fieldId;
            $this->appendBaseArticleFilters($query);
            $query .= ' AND ((fv.value >= ' . $db->quote($monthStart) . ' AND fv.value < ' . $db->quote($nextMonth) . ')';
            $query .= ' OR (fv.value >= ' . $db->quote($utcStart) . ' AND fv.value < ' . $db->quote($utcEnd) . '))';

            $rows = $db->setQuery($query)->loadObjectList() ?: [];
            $counters = $this->formatCounterRows([], $year, $month);
            $seen = [];

            foreach ($rows as $row) {
                $localDay = $this->fieldValueToLocalDate((string) ($row->field_value ?? ''));

                if ($localDay === null) {
                    continue;
                }

                [$rowYear, $rowMonth, $rowDay] = array_map('intval', explode('-', $localDay));

                if ($rowYear !== $year || $rowMonth !== $month) {
                    continue;
                }

                $key = (string) ((int) ('' . $rowYear . $rowMonth . $rowDay));
                $itemId = (int) ($row->id ?? 0);

                if ($itemId && empty($seen[$key][$itemId])) {
                    $seen[$key][$itemId] = true;
                    $counters[$key] = ($counters[$key] ?? 0) + 1;
                }
            }

            return $counters;
        } else {
            return [];
        }

        $query = 'SELECT SUBSTRING(' . $dateColumn . ', 1, 10) AS calendar_day, COUNT(DISTINCT i.id) AS items_count';
        $query .= ' FROM #__content AS i';
        $this->appendBaseArticleFilters($query);
        $query .= ' AND ' . $dateColumn . ' >= ' . $db->quote($monthStart . ' 00:00:00');
        $query .= ' AND ' . $dateColumn . ' < ' . $db->quote($nextMonth . ' 00:00:00');
        $query .= ' GROUP BY calendar_day';

        $rows = $db->setQuery($query)->loadObjectList() ?: [];
        return $this->formatCounterRows($rows, $year, $month);
    }

    private function formatCounterRows(array $rows, int $year, int $month): array
    {
        $daysInMonth = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))->format('t');
        $counters = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $counters[(string) ((int) ('' . $year . $month . $day))] = 0;
        }

        foreach ($rows as $row) {
            $dayString = $this->normaliseDate($row->calendar_day ?? '');

            if ($dayString === null) {
                continue;
            }

            [$rowYear, $rowMonth, $rowDay] = array_map('intval', explode('-', $dayString));

            if ($rowYear === $year && $rowMonth === $month && $rowDay >= 1 && $rowDay <= $daysInMonth) {
                $key = (string) ((int) ('' . $rowYear . $rowMonth . $rowDay));
                $counters[$key] = (int) $row->items_count;
            }
        }

        return $counters;
    }


    private function calendarKeyFromDate(string $date): ?string
    {
        $date = $this->normaliseDate($date);

        if ($date === null) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return (string) ((int) ('' . $year . $month . $day));
    }

    private function getListingItemId(): int
    {
        $itemId = (int) $this->param('Itemid', 0);

        if (!$itemId) {
            $itemId = $this->input->getInt('Itemid', 0);
        }

        if (!$itemId) {
            $active = Factory::getApplication()->getMenu()->getActive();
            $itemId = $active ? (int) $active->id : 0;
        }

        return $itemId;
    }

    private function makeAbsoluteUrl(string $url): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) || str_starts_with($url, '//')) {
            return $url;
        }

        // Route::_() may return a root-relative URL that already contains Joomla's
        // base path when the site runs from a subdirectory. Return that URL as-is
        // to avoid duplicated paths such as /joomla6/joomla6/blog.html.
        if (str_starts_with($url, '/')) {
            return $url;
        }

        return rtrim(Uri::root(true), '/') . '/' . ltrim($url, '/');
    }

    private function buildCalendarListingUrl(string $dateField, string $date): string
    {
        $params = [
            'articles_calendar_2' => 1,
            $dateField => $date,
            'orderby' => $dateField,
            'orderto' => 'asc',
            'moduleId' => (int) $this->module_id,
        ];

        $itemId = $this->getListingItemId();

        if ($itemId) {
            $params = ['Itemid' => $itemId] + $params;
        }

        return $this->makeAbsoluteUrl(Route::_('index.php?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986), false));
    }

    private function buildArticleUrl(object $item): string
    {
        $slug = (int) $item->id;

        if (!empty($item->alias)) {
            $slug .= ':' . $item->alias;
        }

        $catslug = (int) $item->catid;

        if (!empty($item->category_alias)) {
            $catslug .= ':' . $item->category_alias;
        }

        return $this->makeAbsoluteUrl(Route::_(RouteHelper::getArticleRoute($slug, $catslug, $item->language ?? '*'), false));
    }

    private function getDateItemsByKey(string $dateField, int $year, int $month): array
    {
        $db = Factory::getDbo();
        $dateField = preg_replace('/[^a-zA-Z0-9_]/', '', $dateField);

        if ($year < 1900 || $year > 3000 || $month < 1 || $month > 12) {
            return [];
        }

        $monthStart = sprintf('%04d-%02d-01', $year, $month);
        $nextMonth = (new DateTimeImmutable($monthStart))->modify('first day of next month')->format('Y-m-d');
        $rows = [];

        if ($dateField === 'publish_up' || $dateField === 'created') {
            $dateColumn = $dateField === 'publish_up' ? 'i.publish_up' : 'i.created';
            $query = 'SELECT DISTINCT i.id, i.alias, i.catid, i.language, cat.alias AS category_alias, SUBSTRING(' . $dateColumn . ', 1, 10) AS calendar_day';
            $query .= ' FROM #__content AS i';
            $query .= ' LEFT JOIN #__categories AS cat ON cat.id = i.catid';
            $this->appendBaseArticleFilters($query);
            $query .= ' AND ' . $dateColumn . ' >= ' . $db->quote($monthStart . ' 00:00:00');
            $query .= ' AND ' . $dateColumn . ' < ' . $db->quote($nextMonth . ' 00:00:00');
            $rows = $db->setQuery($query)->loadObjectList() ?: [];
        } elseif (preg_match('/^field([0-9]+)$/', $dateField, $matches)) {
            $fieldId = (int) $matches[1];
            $utcStart = $this->localDateToUtc($monthStart);
            $utcEnd = $this->localDateToUtc($nextMonth);

            $query = 'SELECT DISTINCT i.id, i.alias, i.catid, i.language, cat.alias AS category_alias, fv.value AS field_value';
            $query .= ' FROM #__content AS i';
            $query .= ' LEFT JOIN #__categories AS cat ON cat.id = i.catid';
            $query .= ' INNER JOIN #__fields_values AS fv ON fv.item_id = i.id AND fv.field_id = ' . $fieldId;
            $this->appendBaseArticleFilters($query);
            $query .= ' AND ((fv.value >= ' . $db->quote($monthStart) . ' AND fv.value < ' . $db->quote($nextMonth) . ')';
            $query .= ' OR (fv.value >= ' . $db->quote($utcStart) . ' AND fv.value < ' . $db->quote($utcEnd) . '))';
            $rows = $db->setQuery($query)->loadObjectList() ?: [];

            foreach ($rows as $row) {
                $row->calendar_day = $this->fieldValueToLocalDate((string) ($row->field_value ?? ''));
            }
        } else {
            return [];
        }

        $itemsByKey = [];
        $seen = [];

        foreach ($rows as $row) {
            $dayString = $this->normaliseDate($row->calendar_day ?? '');

            if ($dayString === null) {
                continue;
            }

            [$rowYear, $rowMonth] = array_map('intval', array_slice(explode('-', $dayString), 0, 2));

            if ($rowYear !== $year || $rowMonth !== $month) {
                continue;
            }

            $key = $this->calendarKeyFromDate($dayString);
            $itemId = (int) ($row->id ?? 0);

            if ($key === null || !$itemId || !empty($seen[$key][$itemId])) {
                continue;
            }

            $seen[$key][$itemId] = true;
            $itemsByKey[$key][] = $row;
        }

        return $itemsByKey;
    }

    public function getDateCalendarData(string $dateField, int $year, int $month): array
    {
        $counters = $this->getDateCounters($dateField, $year, $month);
        $data = [];
        $daysInMonth = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))->format('t');

        // Calendar day clicks must always open the configured Listing Itemid/category
        // view with a date filter. Do not route single-result days directly to the
        // article, because that bypasses the selected listing/category layout.
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $key = (string) ((int) ('' . $year . $month . $day));
            $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $count = (int) ($counters[$key] ?? 0);

            $data[$key] = [
                'count' => $count,
                'url' => $count > 0 ? $this->buildCalendarListingUrl($dateField, $date) : '',
            ];
        }

        return $data;
    }

    public function getItems($total = false)
    {
        $db = Factory::getDbo();
        $orderby = $this->input->getCmd('orderby', (string) $this->param('ordering_default', 'created'));
        $orderto = strtolower($this->input->getCmd('orderto', 'desc')) === 'asc' ? 'ASC' : 'DESC';

        if ($total) {
            $query = 'SELECT COUNT(DISTINCT i.id)';
        } else {
            $query = 'SELECT i.*, cat.title as category';
            if (preg_match('/^field([0-9]+)$/', $orderby, $matches)) {
                $query .= ', fv2.value as ' . $db->quoteName($matches[0]);
            }
        }

        $query .= ' FROM #__content as i';
        $query .= ' LEFT JOIN #__categories AS cat ON cat.id = i.catid';

        if (preg_match('/^field([0-9]+)$/', $orderby, $matches)) {
            $query .= ' LEFT JOIN #__fields_values AS fv2 ON fv2.item_id = i.id AND fv2.field_id = ' . (int) $matches[1];
        }

        $this->appendBaseArticleFilters($query);
        $query .= $this->search_query;

        if (!$total) {
            $query .= ' GROUP BY i.id';

            switch ($orderby) {
                case 'title':
                    if ($this->input->getCmd('orderto') === '') {
                        $orderto = 'ASC';
                    }
                    $query .= " ORDER BY i.title {$orderto}";
                    break;
                case 'alias':
                    $query .= " ORDER BY i.alias {$orderto}";
                    break;
                case 'date':
                case 'created':
                    $query .= " ORDER BY i.created {$orderto}";
                    break;
                case 'date_publishing':
                case 'publish_up':
                    $query .= " ORDER BY i.publish_up {$orderto}";
                    break;
                case 'category':
                    $query .= " ORDER BY category {$orderto}";
                    break;
                case 'popular':
                    $query .= " ORDER BY i.hits {$orderto}";
                    break;
                case 'featured':
                    $query .= " ORDER BY i.featured {$orderto}, i.created {$orderto}";
                    break;
                case 'rand':
                    $sessionNum = substr(preg_replace('/[^0-9]/i', '', Factory::getApplication()->getSession()->getId()), 2, 3);
                    $query .= ' ORDER BY RAND(' . (int) $sessionNum . ')';
                    break;
                case 'id':
                default:
                    if (preg_match('/^field([0-9]+)$/', $orderby)) {
                        $query .= " ORDER BY fv2.value {$orderto}";
                    } else {
                        $query .= " ORDER BY i.id {$orderto}";
                    }
            }
        }


        if ($total) {
            $db->setQuery($query);
            return $db->loadResult();
        }

        $db->setQuery($query, $this->limitstart, $this->limit);
        $this->query = $query;
        return $db->loadObjectList() ?: [];
    }

    public function getSearchQuery()
    {
        $db = Factory::getDbo();
        try {
            $timezone = new DateTimeZone((string) Factory::getConfig()->get('offset', 'UTC'));
        } catch (Exception $e) {
            $timezone = new DateTimeZone('UTC');
        }
        $query = '';

        if ($this->input->getString('keyword') !== '') {
            $keyword = mb_substr(trim($this->input->getString('keyword')), 0, 200);
            if ($this->input->getCmd('match') === 'any') {
                $query .= ' AND (';
                $words = preg_split('/\s+/', $keyword, -1, PREG_SPLIT_NO_EMPTY);
                foreach ($words as $k => $word) {
                    $like = $db->quote('%' . $db->escape($word, true) . '%', false);
                    $query .= $k > 0 ? ' OR ' : '';
                    $query .= 'i.title LIKE ' . $like;
                }
                $query .= ')';
            } else {
                $like = $db->quote('%' . $db->escape($keyword, true) . '%', false);
                $query .= ' AND (i.title LIKE ' . $like . ' OR i.introtext LIKE ' . $like . ')';
            }
        }

        $categories = $this->input->get('category', [], 'array');
        $categories = array_values(array_filter(array_map('intval', (array) $categories)));
        if (count($categories)) {
            if ($this->param('restsub', 0)) {
                foreach ($categories as $category) {
                    $subs = (array) $this->module_helper->getSubCategories($category);
                    $categories = array_merge($categories, $subs);
                }
            }
            $categories = array_values(array_unique(array_filter(array_map('intval', $categories))));
            if (count($categories)) {
                $query .= ' AND i.catid IN (' . implode(',', $categories) . ')';
            }
        }

        $authors = $this->input->get('author', [], 'array');
        $authors = array_values(array_filter(array_map('intval', (array) $authors)));
        if (count($authors)) {
            $query .= ' AND i.created_by IN (' . implode(',', $authors) . ')';
        }

        $dateFrom = $this->input->getString('date-from');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $query .= ' AND i.created >= ' . $db->quote($dateFrom . ' 00:00:00');
        }

        $dateTo = $this->input->getString('date-to');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $query .= ' AND i.created <= ' . $db->quote($dateTo . ' 23:59:59');
        }

        $created = $this->normaliseDate($this->input->getString('created'));
        if ($created !== null) {
            $nextDay = (new DateTimeImmutable($created))->modify('+1 day')->format('Y-m-d');
            $query .= ' AND i.created >= ' . $db->quote($created . ' 00:00:00');
            $query .= ' AND i.created < ' . $db->quote($nextDay . ' 00:00:00');
        }

        $publishUp = $this->normaliseDate($this->input->getString('publish_up'));
        if ($publishUp !== null) {
            $nextDay = (new DateTimeImmutable($publishUp))->modify('+1 day')->format('Y-m-d');
            $query .= ' AND i.publish_up >= ' . $db->quote($publishUp . ' 00:00:00');
            $query .= ' AND i.publish_up < ' . $db->quote($nextDay . ' 00:00:00');
        }

        require_once JPATH_SITE . '/modules/mod_articles_calendar_2/helper.php';
        $module_helper = new modArticlesCalendar2Helper();
        $inputArray = $this->input->getArray();

        foreach ($inputArray as $param => $value) {
            if (!preg_match('/^field([0-9]+)$/', (string) $param, $matches)) {
                continue;
            }

            $field_id = (int) $matches[1];
            $query_params = $this->input->get('field' . $field_id, null, 'raw');

            if (is_array($query_params)) {
                $query_params = array_values(array_filter(array_map('trim', $query_params), static fn($v) => $v !== ''));
                if (!count($query_params)) {
                    continue;
                }
            } elseif ($query_params === null || trim((string) $query_params) === '') {
                continue;
            } elseif (!is_array($query_params)) {
                $query_params = mb_substr(trim((string) $query_params), 0, 255);
            }

            $sub_query = 'SELECT DISTINCT item_id FROM #__fields_values WHERE field_id = ' . $field_id;
            $field_params = $module_helper->getCustomField($field_id);

            if (!is_array($query_params)) {
                if ($field_params && $field_params->type === 'calendar') {
                    $queryDate = $this->normaliseDate((string) $query_params);

                    if ($queryDate === null) {
                        continue;
                    }

                    $nextDay = (new DateTimeImmutable($queryDate))->modify('+1 day')->format('Y-m-d');
                    $utcStart = $this->localDateToUtc($queryDate);
                    $utcEnd = $this->localDateToUtc($nextDay);
                    $sub_query .= ' AND ((';
                    $sub_query .= 'value >= ' . $db->quote($queryDate) . ' AND value < ' . $db->quote($nextDay);
                    $sub_query .= ') OR (';
                    $sub_query .= 'value >= ' . $db->quote($utcStart) . ' AND value < ' . $db->quote($utcEnd);
                    $sub_query .= '))';
                } else {
                    $sub_query .= ' AND value LIKE ' . $db->quote('%' . $db->escape((string) $query_params, true) . '%', false);
                }
            } else {
                $quoted = [];
                foreach ($query_params as $qp) {
                    $quoted[] = $db->quote((string) $qp);
                }
                $sub_query .= ' AND value IN (' . implode(',', $quoted) . ')';
            }

            $ids = array_map('intval', Factory::getDbo()->setQuery($sub_query)->loadColumn() ?: []);
            if (count($ids)) {
                $query .= ' AND i.id IN(' . implode(',', $ids) . ')';
            } else {
                $query .= ' AND i.id = 0';
            }
        }

        return $query;
    }

    public function getPagination()
    {
        $pagination = new Pagination($this->total_items, $this->limitstart, $this->limit);
        foreach ($this->input->getArray() as $param => $value) {
            if (in_array($param, ['id', 'start', 'option', 'view', 'task'], true) || !preg_match('/^[a-zA-Z0-9_-]+$/', (string) $param)) {
                continue;
            }
            if (is_array($value)) {
                foreach ($value as $k => $val) {
                    if (!is_scalar($val)) {
                        continue;
                    }
                    $pagination->setAdditionalUrlParam($param . '[' . (int) $k . ']', mb_substr(strip_tags((string) $val), 0, 255));
                }
            } elseif (is_scalar($value)) {
                $pagination->setAdditionalUrlParam($param, mb_substr(strip_tags((string) $value), 0, 255));
            }
        }
        return $pagination;
    }

    public function execPlugins(&$item)
    {
        $app = Factory::getApplication();
        $item->event = new stdClass();
        $item->params = new Registry($item->attribs ?? '');
        $item->text = $item->introtext;

        PluginHelper::importPlugin('content');
        $app->triggerEvent('onContentPrepare', ['com_content.category', &$item, &$item->params, 0]);
        $item->introtext = $item->text;

        $results = $app->triggerEvent('onContentBeforeDisplay', ['com_content.category', &$item, &$item->params, 0]);
        $item->event->beforeDisplayContent = trim(implode("\n", $results));

        $results = $app->triggerEvent('onContentAfterTitle', ['com_content.category', &$item, &$item->params, 0]);
        $item->event->afterDisplayTitle = trim(implode("\n", $results));

        $results = $app->triggerEvent('onContentAfterDisplay', ['com_content.category', &$item, &$item->params, 0]);
        $item->event->afterDisplayContent = trim(implode("\n", $results));
    }

    public function getAuthorById($id)
    {
        $db = Factory::getDbo();
        $query = 'SELECT * FROM #__users WHERE id = ' . (int) $id;
        $db->setQuery($query);
        return $db->loadObject();
    }

    public function getCategoryById($id)
    {
        $db = Factory::getDbo();
        $query = 'SELECT * FROM #__categories WHERE id = ' . (int) $id;
        $db->setQuery($query);
        return $db->loadObject();
    }

    public function saveSearchSession()
    {
        if (!$this->input->getBool('gsearch')) {
            return;
        }

        Factory::getApplication()->getSession()->set('SaveSearchValues', $this->input->getArray());
    }
}
