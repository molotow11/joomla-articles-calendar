<?php
/**
 * @package     Articles Calendar 2
 * @version     1.0.0
 * @author      Andrey Miasoedov in collaboration with Istopan
 * @license     GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
class ArticlesCalendar2ViewCalendar
{
    public function display($search_type = 'com_content')
    {
        $app = Factory::getApplication();
        $override = JPATH_SITE . '/templates/' . $app->getTemplate() . '/html/com_content/gsearch_blog.php';

        ob_start();
        if (is_file($override)) {
            require $override;
        } else {
            require JPATH_SITE . '/plugins/system/articles_calendar_2/template/com_content/gsearch_blog.php';
        }
        return ob_get_clean();
    }
}
