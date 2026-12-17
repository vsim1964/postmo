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
    if(version_compare(CMS_VERSION,'3.2.7','<')||CMS_SCHEMA_VERSION<20){throw new InvalidArgumentException('Требуется Арзамас 3.2.7 или новее.');}
    $settings=site_settings();
    if(theme_public_state()['key']!=='postmo'||page_catalog_profile($settings,content_types())!=='postmo'){
        throw new InvalidArgumentException('Пакет предназначен для действующего Postmo с темой и профилем энциклопедии. Не применяйте на других сайтах.');
    }
    if(!isset(block_registry()['postmo_layout_brand'])){throw new InvalidArgumentException('Сначала включите модуль.');}
}
function pm_layout_settings_save(array $post,array $previous): array
{
    pm_layout_assert_site();
    $action=$post['migration_action']??'';$settings=site_settings();
    $prepared=is_array($previous['prepared']??null)?$previous['prepared']:[];
    $published=is_array($previous['published']??null)?$previous['published']:[];
    $pdo=database();$pdo->beginTransaction();
    try{
        if($action==='prepare'){
            $library=block_library_list();$legacy=blocks_list(true);$menus=menu_list();
            foreach(page_registry() as $scope=>$def){
                // Never overwrite a user's existing draft or publication.
                if(!empty($settings[layout_key($scope,'draft')])||!empty($settings[layout_key($scope,'active')])){continue;}
                $layout=pm_layout_build($scope,$settings,$library,$legacy,$menus);
                layout_save($pdo,$scope,'draft',$layout);$prepared[$scope]=true;
            }
        }elseif($action==='publish'){
            if(($post['reviewed']??'')!=='1'){throw new InvalidArgumentException('Подтвердите проверку черновиков и предупреждений.');}
            if(pm_layout_legacy_issues($settings)&&($post['conditional_reviewed']??'')!=='1'){throw new InvalidArgumentException('Проверьте отмеченные прежние размещения. Подтвердите, что нужные настройки перенесены или сознательно оставлены вне новой компоновки.');}
            $library=block_library_list();
            foreach($prepared as $scope=>$flag){
                if(!isset(page_registry()[$scope])||$flag!==true){continue;}
                $active=$settings[layout_key($scope,'active')]??'';
                // A separately published or edited layout is owned by its administrator.
                if($active!==''){continue;}
                $draft=$settings[layout_key($scope,'draft')]??'';
                if($draft===''){continue;}
                $layout=layout_decode($draft);layout_validate_active($scope,$layout,$library);
                layout_save($pdo,$scope,'active',$layout);
                $published[$scope]=hash('sha256',json_encode($layout,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
            }
        }elseif($action==='rollback'){
            foreach($published as $scope=>$hash){
                if(!isset(page_registry()[$scope])){continue;}
                $active=$settings[layout_key($scope,'active')]??'';
                if(is_string($hash)&&$active!==''&&hash_equals($hash,hash('sha256',$active))){
                    theme_setting_set($pdo,layout_key($scope,'active'),'');
                }
            }
            $published=[];
        }else{throw new InvalidArgumentException('Выберите действие перехода.');}
        // Persist module bookkeeping in the same transaction as the layout changes.
        $config=['prepared'=>$prepared,'published'=>$published];
        extension_save('postmo_layout',true,$config);
        $pdo->commit();return $config;
    }catch(Throwable $e){if($pdo->inTransaction()){$pdo->rollBack();}throw $e;}
}
function pm_layout_settings_form(array $config): void
{
    $settings=site_settings();$prepared=is_array($config['prepared']??null)?$config['prepared']:[];
    ?>
    <p>Этот модуль предназначен только для Postmo. Подготовка создаёт блоки и черновики, не меняя действующие публичные страницы. Уже имеющиеся черновики и публикации сохраняются. Перенесённые обычные размещения располагаются после стартовых блоков в соответствующих регионах; проверьте порядок и возможные повторы.</p>
    <table><thead><tr><th>Тип страницы</th><th>Состояние</th><th>Конструктор</th></tr></thead><tbody>
    <?php foreach(page_type_labels() as $scope=>$label): ?><tr><td><?= e($label) ?></td><td><?= !empty($settings[layout_key($scope,'active')])?'Опубликована':(!empty($settings[layout_key($scope,'draft')])?'Черновик':'Штатная') ?><?= !empty($prepared[$scope])?' · подготовлен модулем':'' ?></td><td><a href="<?= e(url(layout_target_url($scope))) ?>">Открыть</a></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php $issues=pm_layout_legacy_issues($settings);if($issues): ?><h3>Прежние размещения требуют ручной проверки</h3><ul><?php foreach($issues as $issue): ?><li><?= e($issue) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <p>Индивидуальные компоновки и компоновки типов материалов остаются без изменений. В режиме «Только блоки» заголовок и текст материала, словарь и термин заменены контекстными блоками; остальные страницы сохраняют основной шаблон.</p>
    <label for="migration_action">Действие</label><select id="migration_action" name="migration_action"><option value="prepare">Подготовить недостающие черновики</option><option value="publish">Опубликовать подготовленные компоновки</option><option value="rollback">Вернуть штатные шаблоны для неизменённых публикаций модуля</option></select>
    <label class="checkbox-label"><input type="checkbox" name="reviewed" value="1"> Проверил черновики и готов опубликовать их</label>
    <?php if($issues): ?><label class="checkbox-label"><input type="checkbox" name="conditional_reviewed" value="1"> Проверил прежние размещения и перенёс необходимые настройки вручную</label><?php endif; ?>
    <p>Возврат не удаляет блоки, черновики, статьи, меню и прежние размещения. Если опубликованная компоновка была затем изменена вручную, возврат её не затрагивает.</p>
    <?php
}
