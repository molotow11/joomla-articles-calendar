<?php
/**
 * @package     Articles Calendar 2
 * @version     1.0.0
 * @author      Andrey Miasoedov in collaboration with Istopan
 * @license     GNU General Public License version 2 or later.
 */

namespace Istopan\Plugin\System\ArticlesCalendar2\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

class ArticlesCalendar2 extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterDispatch' => 'onAfterDispatch',
        ];
    }

    public function onAfterDispatch(Event $event): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site')) {
            return;
        }


        $input = $app->getInput();

        if ($input->exists('K2ContentBuilder')) {
            return;
        }

        if (!$input->getInt('articles_calendar_2')) {
            return;
        }

        $format = $input->getWord('search_mode', 'html');
        $format = in_array($format, ['html', 'dates'], true) ? $format : 'html';
        $viewFile = JPATH_SITE . '/plugins/system/articles_calendar_2/view/com_content/view.' . $format . '.php';

        if (!is_file($viewFile)) {
            return;
        }

        require_once $viewFile;

        if (!class_exists('ArticlesCalendar2ViewCalendar')) {
            return;
        }

        $view = new \ArticlesCalendar2ViewCalendar();
        $template = $view->display('com_content');

        $app->getDocument()->setBuffer($template, 'component');
    }
}
