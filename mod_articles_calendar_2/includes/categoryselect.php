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
use Joomla\CMS\Uri\Uri;

class JFormFieldCategorySelect extends FormField {	

	public function getInput() {
		return $this->fetchElement($this->name, $this->value, $this->element, $this->options['control'] ?? '');
	}
	
	public function fetchElement($name, $value, &$node, $control_name) {
	
	        $document = Factory::getApplication()->getDocument();
			$document->addStyleSheet(Uri::root(true).'/modules/mod_articles_calendar_2/assets/admin.css');
			
			$mitems[] = HTMLHelper::_('select.option', '', '');
			
			require_once(JPATH_SITE . "/modules/mod_articles_calendar_2/helper.php");
			$helper = new modArticlesCalendar2Helper; 
			$categories = $helper->getCategories();

			foreach($categories as $category) {
				$indent = "";
				for($i = 1; $i < $category->level; $i++) { $indent .= " - "; }
				$mitems[] = HTMLHelper::_('select.option', $category->id, $indent . $category->title);
			}
			
			$output = HTMLHelper::_('select.genericlist',  $mitems, '', 'class="ValueSelect inputbox"', 'value', 'text', '0');		
			$output .= "<div class='clear'></div><ul class='sortableFields'></ul>";
			$output .= "<div class='clear'></div>";
				$output .= "<textarea style='display: none;' name='" . htmlspecialchars($name, ENT_COMPAT, 'UTF-8') . "' class='ValueSelectVal'>" . htmlspecialchars((string) $value, ENT_COMPAT, 'UTF-8') . "</textarea>";
			$output .= "
			
			<style>
				select.ValueSelect { width: 220px; }
			</style>
			
			<script type='text/javascript'>
				
				var FilterPath = '".Uri::root(true)."/modules/mod_articles_calendar_2/';				
				
				if(typeof jQuery == 'undefined') {
					var script = document.createElement('script');
					script.type = 'text/javascript';
					script.src = 'https://code.jquery.com/jquery-3.7.1.min.js';
					document.getElementsByTagName('head')[0].appendChild(script);
				   
					if (script.readyState) { //IE
						script.onreadystatechange = function () {
							if (script.readyState == 'loaded' || script.readyState == 'complete') {
								script.onreadystatechange = null;
								load_ui();
							}
						};
					} else { //Others
						script.onload = function () {
							load_ui();
						};
					}
				}
				else {
					load_ui();
				}
				
				function load_ui() {				
					if(typeof jQuery.ui == 'undefined') {
					   var script = document.createElement('script');
					   script.type = 'text/javascript';
					   script.src = 'https://code.jquery.com/ui/1.14.2/jquery-ui.min.js';
					   document.getElementsByTagName('head')[0].appendChild(script);
										   
					   var style = document.createElement('link');
					   style.rel = 'stylesheet';
					   style.type = 'text/css';
					   style.href = 'https://code.jquery.com/ui/1.14.2/themes/ui-lightness/jquery-ui.css';
					   document.getElementsByTagName('head')[0].appendChild(style);
					   
						if (script.readyState) { //IE
							script.onreadystatechange = function () {
								if (script.readyState == 'loaded' || script.readyState == 'complete') {
									script.onreadystatechange = null;
									load_base();
								}
							};
						} else { //Others
							script.onload = function () {
								load_base();
							};
						}		   
					}
					else {
						load_base();
					}
				}
				
				function load_base() {			
					var base_script = document.createElement('script');
					base_script.type = 'text/javascript';
					base_script.src = FilterPath+'includes/filter.admin.js';
					document.getElementsByTagName('head')[0].appendChild(base_script);					
				}
			</script>
			
			";

			return $output;
	}
	
	public function addOptions(&$mitems, $category) {
		while($category->subs) {
			foreach($category->subs as $category) {
				$indent = "";
				for($i=0; $i < $category->level; $i++) { $indent .= " - "; } 
				$mitems[] = HTMLHelper::_('select.option', $category->id, $indent . $category->title);
				$this->addOptions($category);
			}
		}
	}
}

?>
