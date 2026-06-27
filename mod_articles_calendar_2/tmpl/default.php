<?php
/**
 * @package     Articles Calendar 2
 * @version     1.0.0
 * @author      Andrey Miasoedov in collaboration with Istopan
 * @license     GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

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

articlesCalendar2LoadLanguage('mod_articles_calendar_2', JPATH_SITE . '/modules/mod_articles_calendar_2', (string) $params->get('Language', ''));
$uiTheme = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $params->get('uiTheme', 'ui-lightness'));
$language = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $params->get('Language', 'en-GB'));
$languageMap = [
    'en' => 'en-GB',
    'en_GB' => 'en-GB',
    'en-GB' => 'en-GB',
    'ru' => 'ru',
    'ru_RU' => 'ru',
    'ru-RU' => 'ru',
    'fr' => 'fr',
    'fr_FR' => 'fr',
    'fr-FR' => 'fr',
    'it' => 'it',
    'it_IT' => 'it',
    'it-IT' => 'it',
    'es' => 'es',
    'es_ES' => 'es',
    'es-ES' => 'es',
    'zh' => 'zh-CN',
    'zh_CN' => 'zh-CN',
    'zh-CN' => 'zh-CN',
    'pl' => 'pl',
    'pl_PL' => 'pl',
    'pl-PL' => 'pl',
    'el' => 'el',
    'el_GR' => 'el',
    'el-GR' => 'el',
    'pt' => 'pt-BR',
    'pt_BR' => 'pt-BR',
    'pt-BR' => 'pt-BR',
];
$language = $languageMap[$language] ?? 'en-GB';
$dateField = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $params->get('date_field', 'created'));
$itemId = (int) $params->get('Itemid', 0);
$activeMenu = $app->getMenu()->getActive();
if (!$itemId && $activeMenu) {
    $itemId = (int) $activeMenu->id;
}
$moduleId = (int) $module->id;
$moduleClass = htmlspecialchars((string) $params->get('moduleclass_sfx'), ENT_COMPAT, 'UTF-8');
$routedAjaxUrl = $itemId ? Route::_('index.php?Itemid=' . $itemId, false) : Uri::current();

// Keep Joomla's routed URL intact. Route::_() may already include the site's subfolder
// (e.g. /joomla6/blog.html). Prefixing Uri::root() again would produce
// /joomla6/joomla6/blog.html and the calendar AJAX request would fail.
if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $routedAjaxUrl) || str_starts_with($routedAjaxUrl, '//')) {
    $ajaxUrl = $routedAjaxUrl;
} elseif (str_starts_with($routedAjaxUrl, '/')) {
    $ajaxUrl = $routedAjaxUrl;
} else {
    $ajaxUrl = rtrim(Uri::root(true), '/') . '/' . ltrim($routedAjaxUrl, '/');
}
?>

<link type="text/css" href="https://code.jquery.com/ui/1.14.2/themes/<?php echo $uiTheme; ?>/jquery-ui.css" rel="stylesheet" />

<style>
    .articles-calendar * { border-radius: 0px !important; font-family: unset !important; }
    .articles-calendar .ui-datepicker, .articles-calendar .ui-datepicker-header { border-radius: 3px !important; }
    .articles-calendar .ui-datepicker-header { background-image: none !important; }
    .articles-calendar img.loading { width: 50px; display: block; margin: 0 auto; }
    .articles-calendar span.counter {
        display: block;
        width: 100%;
        margin: 0px !important;
        padding: 0px !important;
        text-align: center;
        font-size: 17px;
        font-weight: normal;
        float: none !important;
        border: none !important;
        background: #fff !important;
    }
    .articles-calendar a.active span.counter { outline: 1px solid #fad42e !important; background: #fbec88 !important; }
    .articles-calendar .ui-datepicker { width: 22em; max-width: 100%; }
    .articles-calendar a.ui-state-default,
    .articles-calendar .ui-widget-content a.ui-state-default,
    .articles-calendar .ui-widget-header a.ui-state-default { font-weight: normal !important; cursor: default; }
    .articles-calendar a.active,
    .articles-calendar .ui-datepicker-prev, .articles-calendar .ui-datepicker-next { cursor: pointer !important; }
    .articles-calendar .ui-datepicker-header .ui-state-hover { background: none !important; border: none !important; }
</style>

<div class="articles-calendar <?php echo $moduleClass; ?>">
    <div id="datepicker<?php echo $moduleId; ?>">
        <img class="loading" src="<?php echo htmlspecialchars(Uri::root(true) . '/modules/mod_articles_calendar_2/tmpl/loading.png', ENT_COMPAT, 'UTF-8'); ?>" alt="" />
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="https://code.jquery.com/ui/1.14.2/jquery-ui.min.js" crossorigin="anonymous"></script>
<script>
jQuery(document).ready(function($) {
    <?php
        $date_initial = date('Y-n');
        $day = '';
        $date_default = '';
        $input = $app->getInput();

        // When the module is displayed on the filtered listing page, preserve
        // the selected day in the datepicker, but request counters only for the
        // selected month. Passing a full YYYY-MM-DD value to the counters AJAX
        // endpoint returns an empty response because that endpoint expects YYYY-M.
        $day = (string) $input->getString($dateField, '');

        if ($day === '') {
            $query = $input->getArray();
            $keys = array_keys($query);
            for ($i = 0; $i < count($keys); $i++) {
                if (in_array($keys[$i], ['articles_calendar_2'], true) && isset($keys[$i + 1])) {
                    $day = (string) $query[$keys[$i + 1]];
                    break;
                }
            }
        }

        if ($day !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $day) ?: DateTime::createFromFormat('Y-n-j', $day);
            if ($date) {
                $date_initial = $date->format('Y-n');
                $date_default = $date->format('Y-m-d');
            }
        }
    ?>
    var year_month = <?php echo json_encode($date_initial); ?>;
    var date_default = <?php echo json_encode($date_default); ?>;
    var ajaxUrl = <?php echo json_encode($ajaxUrl); ?>;
    var dateField = <?php echo json_encode($dateField); ?>;
    var moduleId = <?php echo (int) $moduleId; ?>;
    var itemId = <?php echo (int) $itemId; ?>;
    var calendarLanguage = <?php echo json_encode($language); ?>;

    function getDatepickerRegionalOptions(language) {
        if (!$.datepicker) {
            return {};
        }

        var regional = {
            'en-GB': {
                closeText: 'Done', prevText: 'Prev', nextText: 'Next', currentText: 'Today',
                monthNames: ['January','February','March','April','May','June','July','August','September','October','November','December'],
                monthNamesShort: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
                dayNames: ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],
                dayNamesShort: ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'],
                dayNamesMin: ['Su','Mo','Tu','We','Th','Fr','Sa'],
                weekHeader: 'Wk', firstDay: 1, isRTL: false, showMonthAfterYear: false, yearSuffix: ''
            },
            'ru': {
                closeText: 'Закрыть', prevText: 'Пред', nextText: 'След', currentText: 'Сегодня',
                monthNames: ['Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'],
                monthNamesShort: ['Янв','Фев','Мар','Апр','Май','Июн','Июл','Авг','Сен','Окт','Ноя','Дек'],
                dayNames: ['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'],
                dayNamesShort: ['вск','пнд','втр','срд','чтв','птн','сбт'],
                dayNamesMin: ['Вс','Пн','Вт','Ср','Чт','Пт','Сб'],
                weekHeader: 'Нед', firstDay: 1, isRTL: false, showMonthAfterYear: false, yearSuffix: ''
            },
            'fr': {
                closeText: 'Fermer', prevText: 'Précédent', nextText: 'Suivant', currentText: 'Aujourd\u2019hui',
                monthNames: ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'],
                monthNamesShort: ['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'],
                dayNames: ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'],
                dayNamesShort: ['dim.','lun.','mar.','mer.','jeu.','ven.','sam.'],
                dayNamesMin: ['D','L','M','M','J','V','S'],
                weekHeader: 'Sem.', firstDay: 1, isRTL: false, showMonthAfterYear: false, yearSuffix: ''
            },
            'it': {
                closeText: 'Chiudi', prevText: 'Prec', nextText: 'Succ', currentText: 'Oggi',
                monthNames: ['Gennaio','Febbraio','Marzo','Aprile','Maggio','Giugno','Luglio','Agosto','Settembre','Ottobre','Novembre','Dicembre'],
                monthNamesShort: ['Gen','Feb','Mar','Apr','Mag','Giu','Lug','Ago','Set','Ott','Nov','Dic'],
                dayNames: ['Domenica','Lunedì','Martedì','Mercoledì','Giovedì','Venerdì','Sabato'],
                dayNamesShort: ['Dom','Lun','Mar','Mer','Gio','Ven','Sab'],
                dayNamesMin: ['Do','Lu','Ma','Me','Gi','Ve','Sa'],
                weekHeader: 'Sm', firstDay: 1, isRTL: false, showMonthAfterYear: false, yearSuffix: ''
            },
            'es': {
                closeText: 'Cerrar', prevText: 'Anterior', nextText: 'Siguiente', currentText: 'Hoy',
                monthNames: ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'],
                monthNamesShort: ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'],
                dayNames: ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'],
                dayNamesShort: ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'],
                dayNamesMin: ['Do','Lu','Ma','Mi','Ju','Vi','Sá'],
                weekHeader: 'Sm', firstDay: 1, isRTL: false, showMonthAfterYear: false, yearSuffix: ''
            },
            'zh-CN': {
                closeText: '关闭', prevText: '上月', nextText: '下月', currentText: '今天',
                monthNames: ['一月','二月','三月','四月','五月','六月','七月','八月','九月','十月','十一月','十二月'],
                monthNamesShort: ['一月','二月','三月','四月','五月','六月','七月','八月','九月','十月','十一月','十二月'],
                dayNames: ['星期日','星期一','星期二','星期三','星期四','星期五','星期六'],
                dayNamesShort: ['周日','周一','周二','周三','周四','周五','周六'],
                dayNamesMin: ['日','一','二','三','四','五','六'],
                weekHeader: '周', firstDay: 1, isRTL: false, showMonthAfterYear: true, yearSuffix: '年'
            },
            'pl': {
                closeText: 'Zamknij', prevText: 'Poprzedni', nextText: 'Następny', currentText: 'Dziś',
                monthNames: ['Styczeń','Luty','Marzec','Kwiecień','Maj','Czerwiec','Lipiec','Sierpień','Wrzesień','Październik','Listopad','Grudzień'],
                monthNamesShort: ['Sty','Lu','Mar','Kw','Maj','Cze','Lip','Sie','Wrz','Pa','Lis','Gru'],
                dayNames: ['niedziela','poniedziałek','wtorek','środa','czwartek','piątek','sobota'],
                dayNamesShort: ['nie','pn','wt','śr','czw','pt','sob'],
                dayNamesMin: ['N','Pn','Wt','Śr','Cz','Pt','So'],
                weekHeader: 'Tydz', firstDay: 1, isRTL: false, showMonthAfterYear: false, yearSuffix: ''
            },
            'el': {
                closeText: 'Κλείσιμο', prevText: 'Προηγούμενος', nextText: 'Επόμενος', currentText: 'Σήμερα',
                monthNames: ['Ιανουάριος','Φεβρουάριος','Μάρτιος','Απρίλιος','Μάιος','Ιούνιος','Ιούλιος','Αύγουστος','Σεπτέμβριος','Οκτώβριος','Νοέμβριος','Δεκέμβριος'],
                monthNamesShort: ['Ιαν','Φεβ','Μαρ','Απρ','Μάι','Ιουν','Ιουλ','Αυγ','Σεπ','Οκτ','Νοε','Δεκ'],
                dayNames: ['Κυριακή','Δευτέρα','Τρίτη','Τετάρτη','Πέμπτη','Παρασκευή','Σάββατο'],
                dayNamesShort: ['Κυρ','Δευ','Τρι','Τετ','Πεμ','Παρ','Σαβ'],
                dayNamesMin: ['Κυ','Δε','Τρ','Τε','Πε','Πα','Σα'],
                weekHeader: 'Εβδ', firstDay: 1, isRTL: false, showMonthAfterYear: false, yearSuffix: ''
            },
            'pt-BR': {
                closeText: 'Fechar', prevText: 'Anterior', nextText: 'Próximo', currentText: 'Hoje',
                monthNames: ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'],
                monthNamesShort: ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'],
                dayNames: ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'],
                dayNamesShort: ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'],
                dayNamesMin: ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'],
                weekHeader: 'Sm', firstDay: 1, isRTL: false, showMonthAfterYear: false, yearSuffix: ''
            }
        };

        if (regional[language]) {
            $.datepicker.regional[language] = $.extend({}, $.datepicker.regional[language] || {}, regional[language]);
            $.datepicker.setDefaults($.datepicker.regional[language]);

            return $.datepicker.regional[language];
        }

        return $.datepicker.regional[''] || {};
    }

    var datepickerRegionalOptions = getDatepickerRegionalOptions(calendarLanguage);

    function appendQueryParams(url, params) {
        var separator = url.indexOf('?') === -1 ? '?' : '&';
        var parts = [];

        $.each(params, function(name, value) {
            if (value === null || typeof value === 'undefined' || value === '') {
                return;
            }

            parts.push(encodeURIComponent(name) + '=' + encodeURIComponent(value));
        });

        return parts.length ? url + separator + parts.join('&') : url;
    }

    function normaliseCounterEntry(entry) {
        if (entry && typeof entry === 'object') {
            return {
                count: parseInt(entry.count, 10) || 0,
                url: entry.url || ''
            };
        }

        return {
            count: parseInt(entry, 10) || 0,
            url: ''
        };
    }

    function buildListingUrl(selectedDate) {
        var params = {
            articles_calendar_2: 1,
            orderby: dateField,
            orderto: 'asc',
            moduleId: moduleId
        };

        params[dateField] = selectedDate;

        if (itemId) {
            params.Itemid = itemId;
        }

        return appendQueryParams(ajaxUrl, params);
    }

    function navigateToCalendarDay(cell, anchor) {
        var counter = parseInt(anchor.find('span.counter').text(), 10) || 0;

        if (!anchor.length || counter <= 0) {
            return false;
        }

        var day = ('0' + parseInt(getDayNumber(cell), 10)).slice(-2);
        var month = ('0' + (parseInt(cell.data('month'), 10) + 1)).slice(-2);
        var year = parseInt(cell.data('year'), 10);
        var selectedDate = year + '-' + month + '-' + day;
        var url = anchor.data('articlesCalendarUrl') || buildListingUrl(selectedDate);

        if (url) {
            window.location.href = url;
            return true;
        }

        return false;
    }

    var pickerElement = document.getElementById('datepicker<?php echo $moduleId; ?>');
    if (pickerElement && pickerElement.addEventListener) {
        pickerElement.addEventListener('click', function(event) {
            var target = event.target;
            var anchorElement = null;

            while (target && target !== pickerElement) {
                if (target.tagName && target.tagName.toLowerCase() === 'a') {
                    anchorElement = target;
                    break;
                }
                target = target.parentNode;
            }

            if (!anchorElement) {
                return;
            }

            var anchor = $(anchorElement);
            var cell = anchor.closest('td');

            // Only day cells belong to the datepicker calendar table. Header links
            // such as previous/next month must remain available to jQuery UI.
            if (!cell.length || !cell.closest('.ui-datepicker-calendar').length) {
                return;
            }

            // Block every non-active day before jQuery UI receives the click. If
            // this is not done, jQuery UI selects the zero-count date, redraws the
            // calendar, and removes the counters/links we injected via AJAX.
            if (!anchor.hasClass('active')) {
                event.preventDefault();
                event.stopPropagation();
                if (event.stopImmediatePropagation) {
                    event.stopImmediatePropagation();
                }
                return;
            }

            if (navigateToCalendarDay(cell, anchor)) {
                event.preventDefault();
                event.stopPropagation();
                if (event.stopImmediatePropagation) {
                    event.stopImmediatePropagation();
                }
            }
        }, true);
    }

    getCalendarInitial(year_month);

    function normaliseYearMonth(value) {
        var match = String(value || '').match(/^(\d{4})-(\d{1,2})(?:-\d{1,2})?$/);

        if (!match) {
            return value;
        }

        return match[1] + '-' + parseInt(match[2], 10);
    }

    function requestCounters(year_month, callback) {
        $.ajax({
            data: {
                articles_calendar_2: 1,
                date: normaliseYearMonth(year_month),
                search_mode: 'dates',
                date_field: dateField,
                moduleId: moduleId
            },
            type: 'GET',
            dataType: 'json',
            cache: false,
            url: ajaxUrl,
            success: callback,
            error: function(xhr) {
                if (window.console && console.error) {
                    console.error('Articles Calendar 2: could not load date counters.', xhr.responseText || xhr.statusText);
                }
                $('#datepicker<?php echo $moduleId; ?> img.loading').hide();
                $('#datepicker<?php echo $moduleId; ?> .ui-datepicker').show();
            }
        });
    }

    function getDayNumber(cell) {
        var anchor = cell.find('a').first();
        var node = anchor.contents().filter(function() {
            return this.nodeType === 3;
        }).first();

        return $.trim(node.text() || anchor.text());
    }

    function applyCounters(counters) {
        var picker = $('#datepicker<?php echo $moduleId; ?>');

        picker.find('span.counter').remove();
        picker.find('a.active').removeClass('active');

        picker.find('.ui-datepicker-calendar td').each(function() {
            var cell = $(this);
            var anchor = cell.find('a').first();

            if (!anchor.length || typeof cell.data('year') === 'undefined' || typeof cell.data('month') === 'undefined') {
                return;
            }

            var day = parseInt(getDayNumber(cell), 10);
            var month = parseInt(cell.data('month'), 10) + 1;
            var year = parseInt(cell.data('year'), 10);
            var key = String(parseInt(String(year) + String(month) + String(day), 10));
            var entry = normaliseCounterEntry(typeof counters[key] !== 'undefined' ? counters[key] : 0);
            var count = entry.count;

            anchor.append("<span class='counter'>" + count + "</span>");
            anchor.off('click.articlesCalendar')
                .removeData('articlesCalendarUrl')
                .attr('href', '#');

            if (count > 0) {
                anchor.addClass('active');
                if (entry.url) {
                    anchor.data('articlesCalendarUrl', entry.url).attr('href', entry.url);
                }

                anchor.on('click.articlesCalendar', function(e) {
                    var activeAnchor = $(this);
                    var activeCell = activeAnchor.closest('td');

                    if (navigateToCalendarDay(activeCell, activeAnchor)) {
                        e.preventDefault();
                        e.stopPropagation();
                        if (e.stopImmediatePropagation) {
                            e.stopImmediatePropagation();
                        }
                        return false;
                    }
                });
            }

            cell.off('click.articlesCalendar');
        });

        picker.find('img.loading').hide();
        picker.find('.ui-datepicker').show();
    }

    function getCalendarInitial(year_month) {
        requestCounters(year_month, function(counters) {
            $('#datepicker<?php echo $moduleId; ?>').datepicker($.extend({}, datepickerRegionalOptions, {
                defaultDate: date_default || null,
                dateFormat: 'yy-mm-dd',
                onChangeMonthYear: function(year, month) {
                    var year_month = year + '-' + month;
                    $('#datepicker<?php echo $moduleId; ?> img.loading').show();
                    $('#datepicker<?php echo $moduleId; ?> .ui-datepicker').hide();
                    getNewMonthValues(year_month);
                }
            }));
            $('#datepicker<?php echo $moduleId; ?> .ui-datepicker').hide();
            setTimeout(function() {
                applyCounters(counters || {});
            }, 0);
        });
    }

    function getNewMonthValues(year_month) {
        requestCounters(year_month, function(counters) {
            applyCounters(counters || {});
        });
    }

    $('body').on('click.articlesCalendar', '#datepicker<?php echo $moduleId; ?> .ui-datepicker-calendar td', function(e) {
        var cell = $(this);
        var anchor = cell.find('a').first();

        if (navigateToCalendarDay(cell, anchor)) {
            e.preventDefault();
            e.stopPropagation();
            if (e.stopImmediatePropagation) {
                e.stopImmediatePropagation();
            }
        }

        return false;
    });
});
</script>
