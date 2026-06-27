<?php
/**
 * @package     Articles Calendar 2
 * @version     1.0.0
 * @author      Andrey Miasoedov in collaboration with Istopan
 * @license     GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

$app = Factory::getApplication();

if (!function_exists('articlesCalendar2NormaliseLanguageTag')) {
    function articlesCalendar2NormaliseLanguageTag(?string $tag): ?string
    {
        $tag = trim((string) $tag);

        if ($tag === '') {
            return null;
        }

        $tag = str_replace('_', '-', $tag);
        $map = [
            'en' => 'en-GB',
            'en-GB' => 'en-GB',
            'el' => 'el-GR',
            'el-GR' => 'el-GR',
            'fr' => 'fr-FR',
            'fr-FR' => 'fr-FR',
            'it' => 'it-IT',
            'it-IT' => 'it-IT',
            'es' => 'es-ES',
            'es-ES' => 'es-ES',
            'ru' => 'ru-RU',
            'ru-RU' => 'ru-RU',
            'pl' => 'pl-PL',
            'pl-PL' => 'pl-PL',
            'pt' => 'pt-BR',
            'pt-BR' => 'pt-BR',
            'zh' => 'zh-CN',
            'zh-CN' => 'zh-CN',
        ];

        return $map[$tag] ?? (preg_match('/^[a-z]{2,3}-[A-Z]{2}$/', $tag) ? $tag : null);
    }
}

if (!function_exists('articlesCalendar2LoadLanguage')) {
    function articlesCalendar2LoadLanguage(string $extension, string $basePath, ?string $selectedLanguage = null): void
    {
        $lang = Factory::getLanguage();
        $siteLanguage = articlesCalendar2NormaliseLanguageTag($lang->getTag());
        $selectedLanguage = articlesCalendar2NormaliseLanguageTag($selectedLanguage);

        // Joomla 6 extension-local language files live in:
        // <extension>/language/<tag>/<extension>.ini
        // Load en-GB first as fallback, then the site language and the
        // module-selected language so translations override the fallback.
        $languages = array_values(array_unique(array_filter([
            'en-GB',
            $siteLanguage,
            $selectedLanguage,
        ])));

        foreach ($languages as $languageTag) {
            $lang->load($extension, $basePath, $languageTag, true, false);
        }
    }
}


require_once JPATH_SITE . '/plugins/system/articles_calendar_2/models/com_content/model.php';
$model = new ArticlesCalendar2ModelCalendar();
$selectedLanguage = is_object($model->module_params) && isset($model->module_params->Language) ? (string) $model->module_params->Language : '';
articlesCalendar2LoadLanguage('mod_articles_calendar_2', JPATH_SITE . '/modules/mod_articles_calendar_2', $selectedLanguage);
articlesCalendar2LoadLanguage('plg_system_articles_calendar_2', JPATH_SITE . '/plugins/system/articles_calendar_2', $selectedLanguage);

$model->limit = $app->getInput()->getInt('limit', 10);
$columns = max(1, $app->getInput()->getInt('columned', 1));
$items = $model->getItems();

$day = '';
$query = $app->getInput()->getArray();
$keys = array_keys($query);
for ($i = 0; $i < count($keys); $i++) {
    if (in_array($keys[$i], ['articles_calendar_2'], true) && isset($keys[$i + 1])) {
        $rawDay = (string) $query[$keys[$i + 1]];
        $dayObject = DateTime::createFromFormat('Y-m-d', $rawDay);
        if ($dayObject) {
            $locale = articlesCalendar2NormaliseLanguageTag($selectedLanguage);
            if (!$locale) {
                $locale = Factory::getLanguage()->getLocale();
                if (is_array($locale) && count($locale) > 1) {
                    $locale = $locale[0];
                }
            }
            $formatter = new IntlDateFormatter($locale, IntlDateFormatter::SHORT, IntlDateFormatter::SHORT);
            $formatter->setPattern('d MMMM yyyy');
            $day = $formatter->format($dayObject);
        }
    }
}
$resultPhrase = Text::_('PLG_SYSTEM_ARTICLES_CALENDAR_2_RESULT_PHRASE_DEFAULT');
if ($resultPhrase === 'PLG_SYSTEM_ARTICLES_CALENDAR_2_RESULT_PHRASE_DEFAULT') {
    $resultPhrase = 'Results for day: ';
}
?>

<style>
    .blog-gsearch img { max-width: 100%; }
    .blog-gsearch div.pagination { text-align: center; float: none; width: 100%; margin: 40px 0 0 0; }
    .blog-gsearch ul.pagination { display: inline-block; margin: 0 auto; float: none; }
    .blog-gsearch .item { margin-top: 30px; }
    .blog-gsearch .item .item-info { font-size: 12px; margin: 20px 0 20px 0; padding-bottom: 10px; border-bottom: 1px solid #eee; }
    .blog-gsearch .item .item-info ul { list-style: none; margin: 0; padding: 0; }
    .blog-gsearch .item .item-info li { display: inline-block; position: relative; margin-right: 15px; }
    .blog-gsearch .item.unmarged { margin-left: 0px !important; }
    .row-fluid [class*="span"] { display: block; float: left; width: 100%; min-height: 30px; margin-left: 2.127659574468085%; box-sizing: border-box; }
    .row-fluid [class*="span"]:first-child { margin-left: 0; }
    .row-fluid .controls-row [class*="span"] + [class*="span"] { margin-left: 2.127659574468085%; }
    .row-fluid .span12 { width: 100%; }
    .row-fluid .span11 { width: 91.48936170212765%; }
    .row-fluid .span10 { width: 82.97872340425532%; }
    .row-fluid .span9 { width: 74.46808510638297%; }
    .row-fluid .span8 { width: 65.95744680851064%; }
    .row-fluid .span7 { width: 57.44680851063829%; }
    .row-fluid .span6 { width: 48.93617021276595%; }
    .row-fluid .span5 { width: 40.42553191489362%; }
    .row-fluid .span4 { width: 31.914893617021278%; }
    .row-fluid .span3 { width: 23.404255319148934%; }
    .row-fluid .span2 { width: 14.893617021276595%; }
    .row-fluid .span1 { width: 6.382978723404255%; }
    @media (max-width: 767px) {
        .row-fluid [class*="span"] { float: none; display: block; width: 100%; margin-left: 0; box-sizing: border-box; }
    }
</style>

<div id="gsearch-results" class="blog blog-gsearch gsearch-results-<?php echo (int) $model->module_id; ?><?php if ($columns > 1) { echo ' columned'; } ?>" itemscope itemtype="https://schema.org/Blog">
    <div class="page-header" style="display: inline-block;">
        <h3><?php echo htmlspecialchars($resultPhrase . $day, ENT_COMPAT, 'UTF-8'); ?></h3>
    </div>

    <div style="clear: both;"></div>

    <div class="itemlist<?php if ($columns > 1) { echo ' row-fluid'; } ?>">
    <?php foreach ($items as $items_counter => $item) {
        $item->slug = $item->alias ? ($item->id . ':' . $item->alias) : $item->id;
        $item->parent_slug = ($item->parent_alias) ? ($item->parent_id . ':' . $item->parent_alias) : $item->parent_id;
        if ($item->parent_alias === 'root') {
            $item->parent_slug = null;
        }
        $item->catslug = $item->category_alias ? ($item->catid . ':' . $item->category_alias) : $item->catid;
        require __DIR__ . '/gsearch_blog_item.php';
    } ?>
    </div>

    <div style="clear: both;"></div>
    <div class="pagination">
        <?php
            $pagination = $model->getPagination();
            $PagesLinks = $pagination->getPagesLinks();
            $PagesLinks = preg_replace('/&amp;limitstart=0/', '', $PagesLinks);
            $PagesLinks = preg_replace('/&amp;page-start=.[0-9]*/', '', $PagesLinks);
            $PagesLinks = preg_replace('/&amp;start=/', '&amp;page-start=', $PagesLinks);
            $PagesLinks = preg_replace('/\?limitstart=0/', '', $PagesLinks);
            $PagesLinks = preg_replace('/\?page-start=.[0-9]*/', '', $PagesLinks);
            $PagesLinks = preg_replace('/\?start=/', '?page-start=', $PagesLinks);
            if (strpos($PagesLinks, '?') === false) {
                $PagesLinks = preg_replace('/&amp;page-start=/', '?page-start=', $PagesLinks);
            }
            echo $PagesLinks;
        ?>
        <div class="clearfix"></div>
        <?php echo $pagination->getPagesCounter(); ?>
    </div>
</div>
