<?php
/**
 * @package     Articles Calendar 2
 * @version     1.0.0
 * @author      Andrey Miasoedov in collaboration with Istopan
 * @license     GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

class JFormFieldHeader extends FormField
{
    protected $type = 'header';

    protected function getInput()
    {
        return '<div class="paramHeaderContainer" style="font-size: 16px; color: #369; margin: 20px 0 20px -160px; padding:10px 17px; background: #d5e7fa; border-bottom: 2px solid #96b0cb;">'
            . '<div class="paramHeaderContent">' . Text::_((string) $this->value) . '</div>'
            . '<div style="clear: both;"></div>'
            . '</div>';
    }
}
