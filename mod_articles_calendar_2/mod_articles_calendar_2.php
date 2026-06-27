<?php
/**
 * @package     Articles Calendar 2
 * @version     1.0.0
 * @author      Andrey Miasoedov in collaboration with Istopan
 * @license     GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;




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
articlesCalendar2LoadLanguage('mod_articles_calendar_2', __DIR__, (string) $params->get('Language', ''));

require ModuleHelper::getLayoutPath('mod_articles_calendar_2', $params->get('layout', 'default'));
