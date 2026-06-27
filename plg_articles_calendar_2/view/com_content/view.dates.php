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
        require_once JPATH_SITE . '/plugins/system/articles_calendar_2/models/com_content/model.php';

        $app = Factory::getApplication();
        $input = $app->getInput();
        $rawDate = $input->getString('date');
        $date_field = preg_replace('/[^a-zA-Z0-9_-]/', '', $input->getCmd('date_field', 'created'));

        if (!preg_match('/^(\d{4})-(\d{1,2})$/', $rawDate, $matches)) {
            echo json_encode([]);
            $app->close();
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $date = sprintf('%04d-%02d', $year, $month);
        $daysInMonth = (int) (new DateTime($date . '-01'))->format('t');

        $model = new ArticlesCalendar2ModelCalendar();
        $res = $model->getDateCalendarData($date_field, $year, $month);

        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        echo json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $app->close();
    }
}
