<?php
declare(strict_types=1);
if(!defined('CMS_ROOT')){http_response_code(404);exit;}
require_once __DIR__.'/render.php';
require_once __DIR__.'/presentations.php';
require_once __DIR__.'/migration.php';

function pm_layout_types(array $config): array
{
    return [
        'postmo_layout_brand'=>['label'=>'Postmo: шапка энциклопедии'],
        'postmo_layout_nav'=>['label'=>'Postmo: основная навигация'],
        'postmo_layout_map'=>['label'=>'Postmo: карта сайта'],
        'postmo_layout_cover'=>['label'=>'Postmo: обложка сайта'],
        'postmo_layout_latest'=>['label'=>'Postmo: новая статья'],
        'postmo_layout_popular'=>['label'=>'Postmo: популярная статья'],
        'postmo_layout_glossary'=>['label'=>'Postmo: словник'],
        'postmo_layout_search'=>['label'=>'Postmo: поиск'],
        'postmo_layout_alpha'=>['label'=>'Postmo: алфавитная навигация'],
        'postmo_layout_footer'=>['label'=>'Postmo: подвал'],
        'postmo_layout_byline'=>['label'=>'Postmo: подпись автора','context'=>'material'],
    ];
}
function pm_layout_nav(array $context): void
{
    $hasMenu=false;
    foreach(menu_list() as $menu){
        if(!$menu['enabled']||$menu['region']!=='navigation'){continue;}
        ob_start();render_menu_items(menu_items((int)$menu['id']));$html=(string)ob_get_clean();
        if(trim($html)===''){continue;}$hasMenu=true;
        echo '<nav class="postmo-nav" aria-label="'.e($menu['label']).'">';
        if($menu['show_title']){echo '<h2 class="block-title">'.e($menu['label']).'</h2>';}
        echo $html.'</nav>';
    }
    if($hasMenu){return;}
    $labels=['concept'=>'Понятия','school_of_thought'=>'Направления','person'=>'Персоналии','work'=>'Произведения','problem_article'=>'Проблемные статьи','interpretation'=>'Интерпретации','author_article'=>'Статьи Владимира Семиненко'];
    $byName=array_column(content_types(),null,'machine_name');$type=(int)($context['catalog_type_id']??0);
    ?><nav class="postmo-layout-nav" aria-label="Основное меню"><?php foreach($labels as $name=>$label):if(!isset($byName[$name])){continue;}$id=(int)$byName[$name]['id']; ?><a href="<?= e(page_catalog_url('',$id)) ?>"<?= $type===$id?' aria-current="page"':'' ?>><?= e($label) ?></a><?php endforeach; ?><span class="postmo-nav-pending" aria-disabled="true">Книги Владимира Семиненко</span></nav><?php
}
function pm_layout_render(array $block,array $context,array $config): void
{
    // The legacy shell already supplies these elements. Do not duplicate them.
    if(!isset($context['layout_mode'])){return;}
    $type=(int)($context['catalog_type_id']??0);
    switch($block['kind']){
        case 'postmo_layout_brand':
            $state=theme_public_state();
            ?><a class="brand postmo-brand postmo-layout-brand" href="<?= e(url()) ?>"><?php if($state['logo']!==''): ?><img class="site-logo" src="<?= e(url('logo.php')) ?>" alt=""><?php endif; ?><span><span class="postmo-wordmark"><?= e($state['site_name']) ?></span><span class="postmo-brand-caption">Энциклопедия постмодерна</span></span></a><?php break;
        case 'postmo_layout_nav':pm_layout_nav($context);break;
        case 'postmo_layout_map':
            static $rendered=false;if($rendered){break;}$rendered=true;
            ?><a class="postmo-map-trigger" data-map-open href="<?= e(url('taxonomy.php')) ?>" aria-haspopup="dialog" aria-controls="postmo-site-map">Карта сайта</a><?php require __DIR__.'/map.php';break;
        case 'postmo_layout_cover':
            if(!empty(site_settings()['postmo_cover'])){echo '<div class="site-block postmo-cover"><img src="'.e(url('logo.php?slot=postmo_cover')).'" alt="Обложка сайта"></div>';}break;
        case 'postmo_layout_latest':pm_layout_featured_block('Новая статья',pm_layout_featured_article($type,false));break;
        case 'postmo_layout_popular':pm_layout_featured_block('Популярная статья',pm_layout_featured_article($type,true));break;
        case 'postmo_layout_glossary':echo pm_layout_glossary_block();break;
        case 'postmo_layout_search':echo pm_layout_search_block();break;
        case 'postmo_layout_alpha':
            $letter=$context['catalog_letter']??'';
            ?><div class="postmo-alphabet-bar"><nav class="postmo-alphabet" aria-label="Алфавитный указатель"><a href="<?= e(page_catalog_url('',$type)) ?>"<?= $letter===''&&!empty($context['catalog_listing'])?' aria-current="page"':'' ?>>Все</a><?php foreach(page_catalog_letters() as $l): ?><a href="<?= e(page_catalog_url($l,$type)) ?>"<?= $letter===$l?' aria-current="page"':'' ?>><?= e($l==='latin'?'A–Z':($l==='other'?'#':$l)) ?></a><?php endforeach; ?></nav></div><?php break;
        case 'postmo_layout_footer':require __DIR__.'/footer.php';break;
        case 'postmo_layout_byline':
            if(($context['source']['type']['machine_name']??'')==='author_article'){echo '<p class="postmo-author-byline">Владимир Семиненко</p>';}break;
    }
}
return ['block_types'=>'pm_layout_types','block_render'=>'pm_layout_render','settings_form'=>'pm_layout_settings_form','settings_save'=>'pm_layout_settings_save'];
