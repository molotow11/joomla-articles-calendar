<?php
/**
 * @package     Articles Calendar 2
 * @version     1.0.0
 * @author      Andrey Miasoedov in collaboration with Istopan
 * @license     GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

class JFormFieldSelectField extends FormField
{
    protected $type = 'selectfield';

    protected function getInput()
    {
        $options = [];
        $options[] = HTMLHelper::_('select.option', 'created', Text::_('MOD_ARTICLES_CALENDAR_2_FIELD_CREATED'));
        $options[] = HTMLHelper::_('select.option', 'publish_up', Text::_('MOD_ARTICLES_CALENDAR_2_FIELD_PUBLISHED'));

        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__fields'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('calendar'))
            ->where($db->quoteName('state') . ' = 1');

        $custom_fields = $db->setQuery($query)->loadObjectList() ?: [];

        foreach ($custom_fields as $field) {
            $options[] = HTMLHelper::_('select.option', 'field' . (int) $field->id, $field->label);
        }

        return HTMLHelper::_('select.genericlist', $options, $this->name, 'class="form-select inputbox"', 'value', 'text', $this->value, $this->id);
    }
}
