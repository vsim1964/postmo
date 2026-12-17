<?php
declare(strict_types=1);

// Site configuration only: no routes, rendering rules or schema changes in CMS.
function pm_presentation_targets(array $types, int $glossaryId=0): array
{
    $out=[];
    foreach(page_registry() as $scope=>$def){
        $out[$scope.':scope:0']=['scope'=>$scope,'level'=>'scope','id'=>0,'label'=>$def['label'],'type'=>''];
    }
    foreach($types as $type){
        $id=(int)$type['id'];if($id<1){continue;}
        $out['material:type:'.$id]=['scope'=>'material','level'=>'type','id'=>$id,'label'=>'Материалы: '.$type['label'],'type'=>$type['machine_name']];
        $out['section:page:'.$id]=['scope'=>'section','level'=>'page','id'=>$id,'label'=>'Раздел: '.$type['label'],'type'=>$type['machine_name']];
    }
    if($glossaryId>0){
        $out['material:page:'.$glossaryId]=['scope'=>'material','level'=>'page','id'=>$glossaryId,'label'=>'Словник','type'=>'@glossary'];
    }
    return $out;
}
function pm_presentation_glossary_id(): int
{
    $q=database()->prepare("SELECT m.id FROM cms_material_keys k JOIN cms_materials m ON m.id=k.material_id WHERE k.machine_name=? AND m.status='published'");
    $q->execute(['postmo_glossary']);return (int)$q->fetchColumn();
}
function pm_presentation_target_spec(array $target,bool $homeCatalog): array
{
    $spec=pm_layout_spec($target['scope'],$homeCatalog);
    if($target['scope']!=='material'||$target['level']==='scope'){return $spec;}
    $type=$target['type'];
    // Only the author-article layout needs the byline. For a glossary, no
    // separate informational fields or images are required.
    $omit=$type==='author_article'?[]:['postmo_layout_byline'];
    if($type==='@glossary'){
        $omit=array_merge($omit,['material_image','material_sidebar_image','material_fields','material_metadata','material_subtitle','material_incoming','material_outgoing','material_terms','postmo_layout_glossary']);
    }
    return array_values(array_filter($spec,static fn($r)=>!in_array($r[0],$omit,true)));
}
function pm_presentation_legacy_matches(array $b,array $target): bool
{
    $scope=$target['scope'];$level=$target['level'];$id=$target['id'];
    if(!in_array($b['page_scope'],['all',$scope],true)){return false;}
    $key=(string)$b['page_key'];$typeId=(int)($b['material_type_id']??0);
    if($key!==''){
        if($level!=='page'||$b['page_scope']!==$scope||$key!==(string)$id){return false;}
    }
    if($typeId){
        if($scope!=='material'){return false;}
        if($level==='type'){return $typeId===$id;}
        if($level==='page'){return $typeId===(int)(content_type_for_material($id)['id']??0);}
        return false;
    }
    return true;
}
function pm_presentation_build(array $target,array $settings,array &$library,array $legacy,array $menus): array
{
    $scope=$target['scope'];$items=[];
    foreach(pm_presentation_target_spec($target,pm_layout_home_catalog($settings)) as [$kind,$region,$weight]){
        $items[]=pm_layout_item(pm_layout_library_block($library,$kind),$region,$weight);
    }
    foreach($legacy as $b){
        if(!pm_presentation_legacy_matches($b,$target)||!block_context_scope_compatible($b['kind'],$scope)||in_array($b['kind'],layout_required($scope),true)){continue;}
        $region=pm_layout_legacy_region($b['region'],$scope);if($region===null){continue;}
        $items[]=pm_layout_item((int)$b['id'],$region,min(10000,1000+(int)$b['weight']),(bool)$b['show_title']);
    }
    foreach($menus as $m){
        if(!$m['enabled']||$m['region']==='navigation'){continue;}
        $region=pm_layout_legacy_region($m['region'],$scope);if($region===null){continue;}
        $items[]=pm_layout_item(pm_layout_library_block($library,'menu',(string)$m['id']),$region,min(10000,2000+(int)$m['weight']),(bool)$m['show_title']);
    }
    if(count($items)>100){throw new InvalidArgumentException('Слишком много размещений: '.$target['label'].'.');}
    $layout=['mode'=>'blocks','items'=>$items];
    layout_validate_active($scope,$layout,$library);return $layout;
}
function pm_presentation_hash(array $layout): string
{
    return hash('sha256',json_encode($layout,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
}
function pm_presentation_lookup(array $targets,string $key): ?array
{
    // Versions 1.0.x used plain scope keys.
    if(isset($targets[$key])){return $targets[$key];}
    return $targets[$key.':scope:0']??null;
}
function pm_presentation_view_specs(array $types): array
{
    $byName=array_column($types,null,'machine_name');$core=[];
    foreach(pm_layout_encyclopedia_types() as $name){
        if(isset($byName[$name])){$core[]=(int)$byName[$name]['id'];}
    }
    $out=[];
    if($core){
        $out['postmo_encyclopedia']=['label'=>'Postmo — Алфавитный каталог энциклопедии','description'=>'Понятия, направления, персоналии и произведения.','types'=>$core,'sort'=>'title','direction'=>'asc','columns'=>['title','type'],'page_size'=>100];
        $out['postmo_recent_date']=['label'=>'Postmo — Материалы по дате','description'=>'Материалы энциклопедии по убыванию даты материала (не даты публикации).','types'=>$core,'sort'=>'date','direction'=>'desc','columns'=>['title','type','date'],'page_size'=>20];
    }
    foreach($types as $type){
        $name=$type['machine_name'];$key='postmo_type_'.(int)$type['id'];
        // ID is stable; no collision from long or renamed machine names.
        $out[$key]=['label'=>'Postmo — '.$type['label'],'description'=>'Алфавитная выборка материалов типа «'.$type['label'].'».','types'=>[(int)$type['id']],'sort'=>'title','direction'=>'asc','columns'=>['title'],'page_size'=>100];
    }
    return $out;
}
function pm_presentation_view_config(array $spec,array $catalog,array $types): array
{
    return view_normalize_config(array_replace(view_default_config(),[
        'types'=>$spec['types'],'columns'=>$spec['columns'],'sort'=>$spec['sort'],'direction'=>$spec['direction'],
        'format'=>'list','page_size'=>$spec['page_size'],'filters'=>['title'],
    ]),$catalog,$types);
}
function pm_presentation_view_fingerprint(array $row): string
{
    return hash('sha256',json_encode([(string)$row['machine_name'],(string)$row['label'],(string)$row['description'],(string)$row['config_json']],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
}
function pm_presentation_prepare_views(PDO $pdo,array $types,array $owned): array
{
    $existing=array_column(views_list(),null,'machine_name');$catalog=view_catalog();
    foreach(pm_presentation_view_specs($types) as $key=>$spec){
        if(isset($existing[$key])){continue;}
        $config=pm_presentation_view_config($spec,$catalog,$types);
        $label=$spec['label'];
        if(!valid_label($label)){$label='Postmo — выборка №'.(int)$spec['types'][0];}
        $row=['machine_name'=>$key,'label'=>$label,'description'=>$spec['description'],'config_json'=>json_encode($config,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)];
        $pdo->prepare('INSERT INTO cms_views(machine_name,label,description,enabled,config_json) VALUES(?,?,?,0,?)')->execute([$key,$label,$row['description'],$row['config_json']]);
        $owned[$key]=['id'=>(int)$pdo->lastInsertId(),'hash'=>pm_presentation_view_fingerprint($row)];
    }
    return $owned;
}
function pm_presentation_publish_views(PDO $pdo,array $owned): void
{
    foreach($owned as $key=>$record){
        if(!is_array($record)||!isset($record['id'],$record['hash'])){continue;}
        $row=view_find((int)$record['id']);
        if(!$row||$row['machine_name']!==$key||!hash_equals($record['hash'],pm_presentation_view_fingerprint($row))){continue;}
        $pdo->prepare('UPDATE cms_views SET enabled=1 WHERE id=?')->execute([(int)$row['id']]);
    }
}
