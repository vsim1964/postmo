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
