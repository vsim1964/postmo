<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('CMS_ROOT',dirname(__DIR__,2));
require CMS_ROOT.'/core/http.php';
require CMS_ROOT.'/modules/types/model.php';
require CMS_ROOT.'/modules/site/pages.php';
require CMS_ROOT.'/modules/blocks/regions.php';
require CMS_ROOT.'/modules/blocks/model.php';
require CMS_ROOT.'/modules/blocks/layout.php';
require CMS_ROOT.'/core/extensions.php';
require __DIR__.'/module.php';
function pm_test(bool $ok,string $label): void{if(!$ok){fwrite(STDERR,"FAIL: $label\n");exit(1);}echo "OK: $label\n";}
$defs=extension_normalize_block_types('postmo_layout',pm_layout_types([]));
pm_test(count($defs)===11,'eleven module block types');
foreach(page_registry() as $scope=>$def){
    $spec=pm_layout_spec($scope);
    $kinds=array_column($spec,0);
    foreach($spec as [$kind,$region,$weight]){
        pm_test(isset($defs[$kind])||isset(block_registry()[$kind]),$scope.' / '.$kind);
        pm_test(isset(layout_regions()[$region]),$scope.' / '.$region);
    }
    foreach(layout_required($scope) as $required){pm_test(count(array_keys($kinds,$required,true))===1,$scope.' required '.$required);}
}
pm_test(pm_layout_legacy_region('material_sidebar','material')==='right','legacy article sidebar');
pm_test(pm_layout_legacy_region('material_sidebar','search')===null,'incompatible legacy region');
pm_test(!in_array('postmo_layout_latest',array_column(pm_layout_spec('home',false),0),true),'noncatalog home has no featured articles');

if(function_exists('page_main_block_kind')){
    $types=[['id'=>5,'machine_name'=>'concept','label'=>'Понятие'],['id'=>7,'machine_name'=>'person','label'=>'Персоналия'],['id'=>9,'machine_name'=>'author_article','label'=>'Авторская статья']];
    $targets=pm_presentation_targets($types,101);
    pm_test(count($targets)===17,'ten basic plus six derived plus glossary');
    pm_test(isset($targets['section:page:5'],$targets['material:type:7'],$targets['material:page:101']),'stable target IDs');
    foreach($targets as $target){
        $spec=pm_presentation_target_spec($target,true);$kinds=array_column($spec,0);
        foreach(layout_required($target['scope']) as $required){pm_test(count(array_keys($kinds,$required,true))===1,'required '.$target['label'].' '.$required);}
    }
    pm_test(in_array('postmo_layout_byline',array_column(pm_presentation_target_spec($targets['material:type:9'],true),0),true),'author byline');
    pm_test(!in_array('postmo_layout_byline',array_column(pm_presentation_target_spec($targets['material:type:7'],true),0),true),'no byline for personality');
    pm_test(!in_array('postmo_layout_glossary',array_column(pm_presentation_target_spec($targets['material:page:101'],true),0),true),'no self glossary link');
    $views=pm_presentation_view_specs($types);
    pm_test(count($views)===5&&$views['postmo_encyclopedia']['types']===[5,7],'encyclopedia excludes author article');
    pm_test($views['postmo_type_9']['types']===[9],'type-specific data view');
    pm_test($views['postmo_recent_date']['sort']==='date','date sorting');
    pm_test(pm_presentation_lookup($targets,'home')===$targets['home:scope:0'],'legacy bookkeeping');
    $b=['page_scope'=>'material','page_key'=>'','material_type_id'=>7];
    pm_test(pm_presentation_legacy_matches($b,$targets['material:type:7'])&&!pm_presentation_legacy_matches($b,$targets['material:type:5']),'type conditions preserved');
}
