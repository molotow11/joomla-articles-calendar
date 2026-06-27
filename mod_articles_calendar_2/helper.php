<?php
/**
 * @package     Articles Calendar 2
 * @version     1.0.0
 * @author      Andrey Miasoedov in collaboration with Istopan
 * @license     GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;

class modArticlesCalendar2Helper
{
    public static function getModuleParams($id, $native = false)
    {
        $id = (int) $id;

        if (!$id) {
            return $native ? new Registry() : (object) [];
        }

        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('id') . ' = ' . $id)
            ->where($db->quoteName('module') . ' = ' . $db->quote('mod_articles_calendar_2'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->where($db->quoteName('published') . ' = 1');

        $result = $db->setQuery($query)->loadObject();

        if (!$result) {
            return $native ? new Registry() : (object) [];
        }

        return $native ? new Registry($result->params) : (json_decode($result->params) ?: (object) []);
    }

    public function getCategories($parent = 0, $params = null)
    {
        $db = Factory::getDbo();
        $categories = [];
        $parent = (int) $parent;
        $categories_restriction = [];

        if ($parent) {
            $query = "SELECT id, title, level FROM #__categories WHERE extension = 'com_content' AND parent_id = {$parent} AND published = 1 ORDER BY title ASC";
        } else {
            if ($params && $params->get('restrict')) {
                $categories_restriction = array_filter(array_map('intval', (array) $this->getCategoriesRestriction($params)));
            }

            if ($params && count($categories_restriction)) {
                $query = 'SELECT id, title, level FROM #__categories WHERE extension = ' . $db->quote('com_content') . ' AND id IN (' . implode(',', $categories_restriction) . ') ORDER BY title ASC';
            } else {
                $query = "SELECT id, title, level FROM #__categories WHERE extension = 'com_content' AND level = 1 AND published = 1 ORDER BY title ASC";
            }
        }

        try {
            $db->setQuery($query);
            $results = $db->loadObjectList() ?: [];
        } catch (Exception $e) {
            $results = [];
        }

        foreach ($results as $category) {
            $categories[] = $category;
            if (Factory::getApplication()->isClient('site') && $params) {
                if ($params->get('restrict')) {
                    if ($params->get('restsub')) {
                        $subs = (array) $this->getCategories($category->id, $params);
                        if (count($subs)) {
                            $categories = array_merge($categories, $subs);
                        }
                    }
                } else {
                    $subs = (array) $this->getCategories($category->id, $params);
                    if (count($subs)) {
                        $categories = array_merge($categories, $subs);
                    }
                }
            } else {
                $subs = (array) $this->getCategories($category->id, $params);
                if (count($subs)) {
                    $categories = array_merge($categories, $subs);
                }
            }
        }

        return $categories;
    }

    public function getCategoriesRestriction($params, $module_id = null)
    {
        $categories = [];
        $app = Factory::getApplication();
        $input = $app->getInput();

        switch ((int) $params->get('restmode')) {
            case 0: // selected
                $categories = preg_split('/\R/', (string) $params->get('restcat'), -1, PREG_SPLIT_NO_EMPTY);
                break;

            case 1: // auto
                if (in_array($input->getCmd('view'), ['featured', 'category'], true)) {
                    $categories[] = $input->getInt('id');
                }

                if (!count($categories)) {
                    $categories[] = 1;
                }
                break;
        }

        return array_values(array_filter(array_map('intval', $categories)));
    }

    public function getSubCategories($parent)
    {
        $db = Factory::getDbo();
        $parent = (int) $parent;
        $query = "SELECT id FROM #__categories WHERE extension = 'com_content' AND parent_id = {$parent} AND published = 1";
        $db->setQuery($query);
        $results = $db->loadColumn() ?: [];

        $categories = [];
        foreach ($results as $catid) {
            $catid = (int) $catid;
            $categories[] = $catid;
            $subs = (array) $this->getSubCategories($catid);
            $categories = array_merge($categories, $subs);
        }

        return $categories;
    }

    public function getTags($params)
    {
        $items = [];
        $db = Factory::getDbo();
        $query = 'SELECT id FROM #__content WHERE state = 1';

        if ($params->get('restrict')) {
            $categories = $this->getCategories(0, $params);
            if (count($categories)) {
                $ids = [];
                foreach ($categories as $c) {
                    $ids[] = (int) $c->id;
                }
                $query .= ' AND catid IN (' . implode(',', $ids) . ')';
            }
        }

        try {
            $db->setQuery($query);
            $items = array_map('intval', $db->loadColumn() ?: []);
        } catch (Exception $e) {
            $items = [];
        }

        if (!count($items)) {
            return [];
        }

        $query = 'SELECT DISTINCT(t.id), t.title FROM #__tags as t';
        $query .= ' LEFT JOIN #__contentitem_tag_map AS tm ON t.id = tm.tag_id';
        $query .= ' WHERE published = 1';
        $query .= ' AND content_item_id IN (' . implode(',', $items) . ')';
        $query .= ' ORDER BY t.title ASC';

        $db->setQuery($query);
        return $db->loadObjectList() ?: [];
    }

    public function getAuthors($params)
    {
        $db = Factory::getDbo();
        $query = 'SELECT created_by FROM #__content WHERE state = 1';

        if ($params->get('restrict')) {
            $categories = $this->getCategoriesRestriction($params);
            if (count($categories)) {
                $query .= ' AND catid IN (' . implode(',', $categories) . ')';
            }
        }

        $db->setQuery($query);
        $items = array_map('intval', $db->loadColumn() ?: []);

        $authors = [];
        if (count($items)) {
            foreach ($items as $created_by) {
                $authors[$created_by] = $created_by;
            }
            $query = 'SELECT id, name FROM #__users WHERE id IN (' . implode(',', $authors) . ')';
        } else {
            return $authors;
        }

        $db->setQuery($query);
        return $db->loadObjectList() ?: [];
    }

    public function getCustomField($id)
    {
        $db = Factory::getDbo();
        $id = (int) $id;
        $query = "SELECT * FROM #__fields WHERE id = {$id}";
        $db->setQuery($query);
        return $db->loadObject();
    }

    public function getFieldValuesFromText($field_id, $type = 'int', $module_id = null)
    {
        $db = Factory::getDbo();
        $field_id = (int) $field_id;
        $query = "SELECT i.id, i.catid, GROUP_CONCAT(DISTINCT field{$field_id}.value SEPARATOR '|') as value";
        $query .= ' FROM #__content as i';
        $query .= " LEFT JOIN #__fields_values AS field{$field_id} ON field{$field_id}.item_id = i.id AND field{$field_id}.field_id = {$field_id}";
        $query .= ' WHERE state = 1';

        $module_params = $this->getModuleParams($module_id, true);
        if ($module_params->get('restrict')) {
            $category_restriction = $this->getCategoriesRestriction($module_params);
            if ($module_params->get('restsub')) {
                $tmp = [];
                foreach ($category_restriction as $catid) {
                    $cats = $this->getSubCategories($catid);
                    $cats[] = (int) $catid;
                    $tmp = array_merge($tmp, $cats);
                }
                $category_restriction = $tmp;
            }
            $category_restriction = array_values(array_unique(array_filter(array_map('intval', $category_restriction))));
            if (count($category_restriction)) {
                $query .= ' AND i.catid IN (' . implode(',', $category_restriction) . ')';
            }
        }

        $query .= ' GROUP BY i.id';
        $db->setQuery($query);
        $result = $db->loadObjectList() ?: [];

        $return = [];
        foreach ($result as $item) {
            if ($item->value) {
                $value = explode('|', $item->value);
                foreach ($value as $val) {
                    $return[] = $type === 'text' ? $val : (int) $val;
                }
            }
        }

        sort($return);
        return array_values(array_unique($return));
    }

    public function getItemExtraFields($iId)
    {
        $db = Factory::getDbo();
        $iId = (int) $iId;
        $query = "SELECT field_id as id, GROUP_CONCAT(value SEPARATOR ';;') AS value FROM #__fields_values WHERE item_id = {$iId} GROUP BY field_id";
        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    public function getItemTags($iId)
    {
        $db = Factory::getDbo();
        $iId = (int) $iId;
        $query = "SELECT m.tag_id as id, t.title as name FROM #__contentitem_tag_map as m
                    LEFT JOIN #__tags as t ON t.id = m.tag_id
                    WHERE m.type_alias = 'com_content.article' AND content_item_id = {$iId}";
        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    public function getItemsTitles($params)
    {
        $db = Factory::getDbo();
        $query = 'SELECT i.title FROM #__content as i WHERE state = 1';

        if ($params->get('restrict')) {
            $category_restriction = $this->getCategoriesRestriction($params);
            if ($params->get('restsub')) {
                $tmp = [];
                foreach ($category_restriction as $catid) {
                    $cats = $this->getSubCategories($catid);
                    $cats[] = (int) $catid;
                    $tmp = array_merge($tmp, $cats);
                }
                $category_restriction = $tmp;
            }
            $category_restriction = array_values(array_unique(array_filter(array_map('intval', $category_restriction))));
            if (count($category_restriction)) {
                $query .= ' AND i.catid IN (' . implode(',', $category_restriction) . ')';
            }
        }

        $db->setQuery($query);
        return $db->loadColumn() ?: [];
    }
}
