<?php
declare(strict_types=1);

function pm_layout_spec(string $scope,bool $homeCatalog=true): array
{
    $spec=[
        ['postmo_layout_brand','header',10],['postmo_layout_map','header',20],['login','header',30],
        ['postmo_layout_nav','navigation',10],['postmo_layout_alpha','page_header',10],
        ['postmo_layout_search','right',10],['postmo_layout_glossary','right',90],['postmo_layout_footer','footer',10],
    ];
    if(in_array($scope,['catalog','section'],true)||($scope==='home'&&$homeCatalog)){
        array_push($spec,['postmo_layout_cover','right',20],['postmo_layout_latest','right',30],['postmo_layout_popular','right',40]);
    }
    if($scope==='material'){
        array_push($spec,['material_title','page_header',20],['material_subtitle','page_header',30],['postmo_layout_byline','page_header',40],['material_metadata','page_header',50],
            ['material_image','content',10],['material_text','content',20],['material_sidebar_image','right',20],['material_fields','right',30],
            ['material_terms','after_content',10],['material_outgoing','after_content',20],['material_incoming','after_content',30]);
    }elseif($scope==='vocabulary'){
        array_push($spec,['vocabulary_title','page_header',20],['vocabulary_description','content',10],['vocabulary_terms','content',20]);
    }elseif($scope==='term'){
        array_push($spec,['term_path','page_header',20],['term_title','page_header',30],['term_description','content',10],['term_children','content',20],['term_materials','content',30]);
    }
    // Since 3.2.8 the main source is itself a block for the remaining page types.
    if(function_exists('page_main_block_kind')&&($main=page_main_block_kind($scope))!==null){$spec[]=[$main,'content',10];}
    return $spec;
}
function pm_layout_item(int $id,string $region,int $weight,bool $title=false): array
{
    return ['block_id'=>$id,'region'=>$region,'weight'=>$weight,'enabled'=>true,'show_title'=>$title];
}
function pm_layout_library_block(array &$library,string $kind,string $body=''): int
{
    // Reuse an enabled definition with the same kind and source; do not alter any existing block.
    foreach($library as $b){if($b['kind']===$kind&&$b['enabled']&&($kind!=='menu'||$b['body']===$body)){return (int)$b['id'];}}
    $label=block_kinds()[$kind]??null;if($label===null){throw new InvalidArgumentException('Недоступен тип блока: '.$kind);}
    if($kind==='menu'){$label=menu_find((int)$body)['label']??$label;}
    $data=array_replace(block_definition_defaults(),['label'=>$label,'kind'=>$kind,'body'=>$body,'show_title'=>0]);
    $id=block_save(0,block_definition_normalize($data,[],[]));
    $library[]=$data+['id'=>$id];return $id;
}
function pm_layout_home_catalog(array $settings): bool
{
    $kind=$settings['home_kind']??'';
    return !in_array($kind,['material','view'],true)||site_target_path($kind,material_id($settings['home_id']??''))===null;
}
function pm_layout_legacy_region(string $region,string $scope): ?string
{
    if(isset(layout_regions()[$region])){return $region;}
    if($scope!=='material'){return null;}
    return ['material_header'=>'page_header','material_body'=>'after_content','material_sidebar'=>'right','material_related'=>'after_content'][$region]??null;
}
function pm_layout_legacy_issues(array $settings): array
{
    $issues=[];
    foreach(blocks_list(true) as $b){
        if(in_array($b['kind'],array_merge(...array_map('layout_required',array_keys(page_registry()))),true)){
            $issues[]='Основной контекстный блок №'.$b['placement_id'].' — '.$b['label'].' уже предусмотрен новой компоновкой. Проверьте его прежние настройки.';
        }
        if($b['page_key']!==''||$b['material_type_id']!==null){
            $issues[]='Условное размещение №'.$b['placement_id'].' — '.$b['label'].' (перенести в индивидуальную компоновку или компоновку типа материала).';
        }
        if($b['page_scope']==='home'&&str_starts_with($b['region'],'material_')){
            $issues[]='Внутреннее размещение на главной №'.$b['placement_id'].' — '.$b['label'].'.';
        }
        if($b['page_scope']==='all'&&str_starts_with($b['region'],'material_')&&!pm_layout_home_catalog($settings)){
            $issues[]='Внутреннее размещение №'.$b['placement_id'].' — '.$b['label'].' на главной с источником-материалом требует проверки.';
        }
    }
    foreach(menu_list() as $m){if($m['enabled']&&str_starts_with($m['region'],'material_')&&!pm_layout_home_catalog($settings)){$issues[]='Меню «'.$m['label'].'» во внутреннем регионе главной требует проверки.';}}
    return array_values(array_unique($issues));
}
function pm_layout_build(string $scope,array $settings,array &$library,array $legacy,array $menus): array
{
    $items=[];
    foreach(pm_layout_spec($scope,pm_layout_home_catalog($settings)) as [$kind,$region,$weight]){
        $items[]=pm_layout_item(pm_layout_library_block($library,$kind),$region,$weight);
    }
    // Keep unconditional enabled placements. Conditional placements require manual review.
    foreach($legacy as $b){
        if(!in_array($b['page_scope'],['all',$scope],true)||$b['page_key']!==''||$b['material_type_id']!==null||!block_context_scope_compatible($b['kind'],$scope)){continue;}
        if(in_array($b['kind'],layout_required($scope),true)){continue;}
        $region=pm_layout_legacy_region($b['region'],$scope);if($region===null){continue;}
        $items[]=pm_layout_item((int)$b['id'],$region,min(10000,1000+(int)$b['weight']),(bool)$b['show_title']);
    }
    foreach($menus as $m){
        if(!$m['enabled']||$m['region']==='navigation'){continue;}
        $region=pm_layout_legacy_region($m['region'],$scope);if($region===null){continue;}
        $items[]=pm_layout_item(pm_layout_library_block($library,'menu',(string)$m['id']),$region,min(10000,2000+(int)$m['weight']),(bool)$m['show_title']);
    }
    if(count($items)>100){throw new InvalidArgumentException('Слишком много размещений для «'.page_type_labels()[$scope].'». Настройте вручную.');}
    $layout=['mode'=>isset(layout_modes($scope)['blocks'])?'blocks':'native','items'=>$items];
    layout_validate_active($scope,$layout,$library);return $layout;
}
function pm_layout_assert_site(): void
{
    if(version_compare(CMS_VERSION,'3.2.8','<')||CMS_SCHEMA_VERSION<20){throw new InvalidArgumentException('Требуется Арзамас 3.2.8 или новее.');}
    $settings=site_settings();
    if(theme_public_state()['key']!=='postmo'||page_catalog_profile($settings,content_types())!=='postmo'){
        throw new InvalidArgumentException('Пакет предназначен для действующего Postmo с темой и профилем энциклопедии. Не применяйте на других сайтах.');
    }
    if(!isset(block_registry()['postmo_layout_brand'])){throw new InvalidArgumentException('Сначала включите модуль.');}
}
function pm_layout_settings_save(array $post,array $previous): array
{
    pm_layout_assert_site();
    $action=$post['migration_action']??'';$settings=site_settings();$types=content_types();
    $targets=pm_presentation_targets($types,pm_presentation_glossary_id());
    $prepared=is_array($previous['prepared']??null)?$previous['prepared']:[];
    $published=is_array($previous['published']??null)?$previous['published']:[];
    $ownedViews=is_array($previous['data_views']??null)?$previous['data_views']:[];
    $pdo=database();$pdo->beginTransaction();
    try{
        if($action==='prepare'){
            $library=block_library_list();$legacy=blocks_list(true);$menus=menu_list();
            $replace=($post['replace_drafts']??'')==='1';
            foreach($targets as $key=>$t){
                $scope=$t['scope'];$level=$t['level'];$id=$t['id'];
                $dk=layout_key($scope,'draft',$level,$id);$ak=layout_key($scope,'active',$level,$id);
                if(!$replace&&(!empty($settings[$dk])||!empty($settings[$ak]))){continue;}
                $layout=pm_presentation_build($t,$settings,$library,$legacy,$menus);
                layout_save($pdo,$scope,'draft',$layout,$level,$id);
                $prepared[$key]=true;
            }
            $ownedViews=pm_presentation_prepare_views($pdo,$types,$ownedViews);
        }elseif($action==='publish'){
            if(($post['reviewed']??'')!=='1'){throw new InvalidArgumentException('Подтвердите проверку черновиков.');}
            if(pm_layout_legacy_issues($settings)&&($post['conditional_reviewed']??'')!=='1'){throw new InvalidArgumentException('Проверьте отмеченные прежние размещения.');}
            $library=block_library_list();
            foreach($prepared as $key=>$flag){
                $t=pm_presentation_lookup($targets,(string)$key);if(!$t||$flag!==true){continue;}
                $scope=$t['scope'];$level=$t['level'];$id=$t['id'];
                $ak=layout_key($scope,'active',$level,$id);$dk=layout_key($scope,'draft',$level,$id);
                if(!empty($settings[$ak])){continue;}
                $draft=$settings[$dk]??'';if($draft===''){continue;}
                $layout=layout_decode($draft);layout_validate_active($scope,$layout,$library);
                layout_save($pdo,$scope,'active',$layout,$level,$id);
                $published[page_presentation_target($scope,$level,$id)]=pm_presentation_hash($layout);
            }
        }elseif($action==='publish_views'){
            if(($post['reviewed']??'')!=='1'){throw new InvalidArgumentException('Проверьте выборки Views и подтвердите публикацию.');}
            pm_presentation_publish_views($pdo,$ownedViews);
        }elseif($action==='rollback'){
            foreach($published as $key=>$hash){
                $target=pm_presentation_lookup($targets,(string)$key)??page_presentation_parse_target((string)$key);
                if(!$target||!is_string($hash)){continue;}
                $ak=layout_key($target['scope'],'active',$target['level'],$target['id']);
                $active=$settings[$ak]??'';
                if($active!==''&&hash_equals($hash,hash('sha256',$active))){theme_setting_set($pdo,$ak,'');}
            }
            $published=[];
        }else{throw new InvalidArgumentException('Выберите действие перехода.');}
        $config=['prepared'=>$prepared,'published'=>$published,'data_views'=>$ownedViews];
        extension_save('postmo_layout',true,$config);
        $pdo->commit();return $config;
    }catch(Throwable $e){if($pdo->inTransaction()){$pdo->rollBack();}throw $e;}
}
function pm_layout_settings_form(array $config): void
{
    if(version_compare(CMS_VERSION,'3.2.8','<')){echo '<p>Обновите Арзамас до 3.2.8.</p>';return;}
    $settings=site_settings();$prepared=is_array($config['prepared']??null)?$config['prepared']:[];
    $types=content_types();$targets=pm_presentation_targets($types,pm_presentation_glossary_id());
    $views=array_column(views_list(),null,'machine_name');
    ?>
    <h3>Представления страниц Postmo</h3>
    <p>Подготовка создаёт десять общих компоновок, представления типов материалов и разделов, индивидуальный словник (если опубликован). Публичные настройки при подготовке не меняются. <a href="<?= e(url('admin/page-presentations.php')) ?>">Все представления страниц в CMS</a>.</p>
    <table><thead><tr><th>Представление</th><th>Уровень</th><th>Состояние</th><th>Действия</th></tr></thead><tbody>
    <?php foreach($targets as $key=>$t):$scope=$t['scope'];$level=$t['level'];$id=$t['id']; ?><tr>
    <td><?= e($t['label']) ?></td><td><?= e(layout_level_label($level)) ?></td><td><?= e(page_presentation_status($settings,$scope,$level,$id)) ?><?= !empty($prepared[$key])||($level==='scope'&&!empty($prepared[$scope]))?' · Postmo':'' ?></td>
    <td><a href="<?= e(url(page_presentation_url($scope,$level,$id))) ?>">Представление</a> · <a href="<?= e(url(layout_target_url($scope,$level,$id))) ?>">Компоновка</a></td></tr><?php endforeach; ?>
    </tbody></table>
    <h3>Представления данных (Views)</h3>
    <p>Выборки создаются отключёнными. Их можно настроить и просмотреть в стандартном редакторе Views. Существующие выборки не меняются. Новая и популярная статьи в боковой колонке по-прежнему используют специальные блоки Postmo: штатный Views пока не сортирует по времени создания или числу просмотров.</p>
    <table><thead><tr><th>Выборка</th><th>Системное имя</th><th>Состояние</th><th>Действие</th></tr></thead><tbody>
    <?php foreach(pm_presentation_view_specs($types) as $key=>$spec):$v=$views[$key]??null; ?><tr><td><?= e($spec['label']) ?></td><td><code><?= e($key) ?></code></td><td><?= !$v?'Не создана':($v['enabled']?'Опубликована':'Отключена') ?></td><td><?php if($v): ?><a href="<?= e(url('admin/view-edit.php?id='.$v['id'])) ?>">Настроить</a> · <a href="<?= e(url('admin/view-preview.php?id='.$v['id'])) ?>">Предпросмотр</a><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php $issues=pm_layout_legacy_issues($settings);if($issues): ?><h3>Прежние размещения требуют проверки</h3><ul><?php foreach($issues as $issue): ?><li><?= e($issue) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <label for="migration_action">Действие</label><select id="migration_action" name="migration_action">
    <option value="prepare">Подготовить представления Postmo и выборки Views</option>
    <option value="publish">Опубликовать подготовленные компоновки без собственной публикации</option>
    <option value="publish_views">Опубликовать созданные модулем неизменённые выборки Views</option>
    <option value="rollback">Вернуть наследование или штатные шаблоны для неизменённых публикаций модуля</option></select>
    <label class="checkbox-label"><input type="checkbox" name="replace_drafts" value="1"> Заменить существующие черновики перечисленных представлений на конфигурацию Postmo (не меняет опубликованные компоновки)</label>
    <label class="checkbox-label"><input type="checkbox" name="reviewed" value="1"> Проверил черновики или выборки и готов опубликовать их</label>
    <?php if($issues): ?><label class="checkbox-label"><input type="checkbox" name="conditional_reviewed" value="1"> Проверил прежние размещения и перенёс недостающие настройки вручную</label><?php endif; ?>
    <p>Если уже есть собственная публикация, новый черновик можно опубликовать только отдельно в конструкторе. Пакетный возврат не меняет выборки Views и не удаляет блоки, статьи, меню и черновики.</p>
    <?php
}
