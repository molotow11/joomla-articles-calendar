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
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;

$model->module_params->show_info = $model->module_params->show_info ?? 1;
$model->module_params->text_limit = $model->module_params->text_limit ?? 0;
$model->module_params->image_empty = $model->module_params->image_empty ?? '';
$model->module_params->show_introtext = $model->module_params->show_introtext ?? 1;
$model->module_params->show_readmore = $model->module_params->show_readmore ?? 1;

$image_type = ''; // intro || text
$images = json_decode($item->images ?: '{}');
$ImageIntro = !empty($images->image_intro) ? 1 : 0;
preg_match('/(<img[^>]+>)/i', $item->introtext, $matches);
$ImageInText = count($matches);
$ImagesTab = 0;

if (PluginHelper::isEnabled('system', 'imagestab')) {
    $db = Factory::getDbo();
    $db->setQuery('SELECT COUNT(*) FROM #__content_images_data WHERE article_id = ' . (int) $item->id);
    $ImagesTab = (int) $db->loadResult();
}

if ($image_type === 'intro' || $ImagesTab) {
    $item->introtext = trim(strip_tags($item->introtext, '<h2><h3>'));
}

if ($model->module_params->text_limit) {
    preg_match('/(<img[^>]+>)/i', $item->introtext, $images_text);
    $item->introtext = trim(strip_tags($item->introtext, '<h2><h3>'));
    $item->introtext = mb_strimwidth($item->introtext, 0, (int) $model->module_params->text_limit, '...', 'utf-8');
    if (count($images_text) && ($image_type === 'text' || ($image_type === '' && !$ImageIntro))) {
        if (strpos($images_text[0], '://') === false) {
            $parts = explode('src="', $images_text[0]);
            if (count($parts) > 1) {
                $images_text[0] = $parts[0] . 'src="' . Uri::root() . $parts[1];
            }
        }
        $item->introtext = $images_text[0] . $item->introtext;
    }
}

$model->execPlugins($item);
$articleUrl = Route::_(RouteHelper::getArticleRoute($item->slug, $item->catslug ?? $item->catid, $item->language));
$articleUrlEsc = htmlspecialchars($articleUrl, ENT_COMPAT, 'UTF-8');
$categoryUrlEsc = htmlspecialchars(Route::_(RouteHelper::getCategoryRoute($item->catid, $item->language)), ENT_COMPAT, 'UTF-8');
$imageIntro = (string) ($images->image_intro ?? '');
$imageIntroSrc = (preg_match('#^[a-z][a-z0-9+.-]*:#i', $imageIntro) || str_starts_with($imageIntro, '/')) ? $imageIntro : Uri::root() . ltrim($imageIntro, '/');
$imageIntroSrcEsc = htmlspecialchars($imageIntroSrc, ENT_COMPAT, 'UTF-8');
$hasReadmore = trim((string) ($item->fulltext ?? '')) !== '';
?>

<div class="item<?php echo $item->featured ? ' featured' : ''; ?> <?php if ($columns > 1 && ($items_counter % $columns === 0)) { echo 'unmarged'; } ?> <?php if ($columns > 1) { echo 'span' . (12 / $columns); } ?>" itemprop="blogPost" itemscope itemtype="https://schema.org/BlogPosting">
    <h3 itemprop="name" class="item-title">
        <a href="<?php echo $articleUrlEsc; ?>" itemprop="url">
            <?php echo htmlspecialchars($item->title, ENT_COMPAT, 'UTF-8'); ?>
        </a>
    </h3>
    <?php echo $item->event->afterDisplayTitle; ?>
    <?php echo $item->event->beforeDisplayContent; ?>

    <?php if ($ImageIntro && !$ImagesTab && ($image_type === 'intro' || $image_type === '')) { ?>
    <div class="item-image">
        <a href="<?php echo $articleUrlEsc; ?>">
            <img src="<?php echo $imageIntroSrcEsc; ?>" alt="<?php echo htmlspecialchars($images->image_intro_alt ?? '', ENT_COMPAT, 'UTF-8'); ?>" itemprop="thumbnailUrl"/>
        </a>
    </div>
    <?php } ?>

    <?php
    $image_empty = $model->module_params->image_empty;
    if (((!$ImageIntro && $image_type === 'intro') || (!$ImageInText && $image_type === 'text') || (!$ImageIntro && !$ImageInText && $image_type === '')) && $image_empty !== '' && $image_empty !== '-1' && !$ImagesTab) { ?>
    <div class="item-image image-empty">
        <a href="<?php echo $articleUrlEsc; ?>">
            <img src="<?php echo htmlspecialchars(Uri::root() . 'images/' . ltrim((string) $image_empty, '/'), ENT_COMPAT, 'UTF-8'); ?>" itemprop="thumbnailUrl" alt=""/>
        </a>
    </div>
    <?php } ?>

    <?php if ($model->module_params->show_introtext) { ?>
    <div class="item-body">
        <div class="introtext">
            <?php echo $item->introtext; ?>
        </div>
        <div style="clear: both;"></div>
    </div>
    <?php } ?>

    <?php if ($model->module_params->show_readmore && $hasReadmore) { ?>
    <div class="item-readmore">
        <a class="btn btn-secondary" href="<?php echo $articleUrlEsc; ?>"><?php echo str_replace('&amp;hellip;', '&hellip;', htmlspecialchars(Text::_('JGLOBAL_READ_MORE'), ENT_COMPAT, 'UTF-8')); ?></a>
    </div>
    <?php } ?>

    <?php if ($model->module_params->show_info) { ?>
    <div class="item-info">
        <ul>
            <li class="category-name hasTooltip" title="" data-original-title="Category">
                <i class="icon icon-folder"></i>
                <a href="<?php echo $categoryUrlEsc; ?>"><span itemprop="genre"><?php echo htmlspecialchars($model->getCategoryById($item->catid)->title ?? '', ENT_COMPAT, 'UTF-8'); ?></span></a>
            </li>
            <?php
            if (!empty($item->tags)) {
                $tagIds = array_values(array_filter(array_map('intval', explode(',', $item->tags))));
                if (count($tagIds)) {
                    $item->tags = Factory::getDbo()->setQuery('SELECT * FROM #__tags WHERE id IN (' . implode(',', $tagIds) . ')')->loadObjectList();
                    $item->tagLayout = new FileLayout('joomla.content.tags');
                    $articleTags = $item->tagLayout->render($item->tags);
            ?>
            <li class="tags hasTooltip" title="" data-original-title="Tags">
                <i class="icon icon-tags"></i>
                <div style="display: inline-block;">
                <?php echo $articleTags; ?>
                </div>
            </li>
            <?php }} ?>
            <li class="created">
                <i class="icon icon-clock"></i>
                <time datetime="<?php echo htmlspecialchars($item->created, ENT_COMPAT, 'UTF-8'); ?>" itemprop="dateCreated">
                    <?php
                        $day = DateTime::createFromFormat('Y-m-d H:i:s', $item->created);
                        $locale = Factory::getLanguage()->getLocale();
                        if (is_array($locale) && count($locale) > 1) {
                            $locale = $locale[0];
                        }
                        $formatter = new IntlDateFormatter($locale, IntlDateFormatter::SHORT, IntlDateFormatter::SHORT);
                        $formatter->setPattern('d MMMM yyyy');
                        echo $day ? $formatter->format($day) : '';
                    ?>
                </time>
            </li>
        </ul>
    </div>
    <?php } ?>

    <?php echo $item->event->afterDisplayContent; ?>
    <div style="clear: both;"></div>
</div>
<?php if (($items_counter + 1) % $columns === 0) { ?>
<div style="clear: both;"></div>
<?php } ?>
