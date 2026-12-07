<?php
if (!defined('ABSPATH')) exit;

/** Public catalogue and nightly prices. Reception category selection stays manual. */
class GP_Vehicle_Catalog {
    const OPTION = 'gp_vehicle_catalog_overrides_v1';
    const RATE_OPTION = 'gp_public_nightly_tariffs_v1';
    const TARIFFS = [
        'auto_15'=>['label'=>'Auto · tariffa 15', 'day'=>15, 'vehicle_type'=>'piccola'],
        'auto_35'=>['label'=>'Auto · tariffa 35', 'day'=>35, 'vehicle_type'=>'grande'],
        'auto_45'=>['label'=>'Auto · tariffa 45', 'day'=>45, 'vehicle_type'=>'grande'],
        'auto_a'=>['label'=>'Auto · fascia A', 'day'=>20, 'vehicle_type'=>'piccola'],
        'auto_b'=>['label'=>'Auto · fascia B', 'day'=>25, 'vehicle_type'=>'piccola'],
        'auto_c'=>['label'=>'Auto · fascia C', 'day'=>30, 'vehicle_type'=>'grande'],
        'posti_7'=>['label'=>'7 posti', 'day'=>40, 'vehicle_type'=>'grande'],
        'posti_8_9'=>['label'=>'8 / 9 posti', 'day'=>50, 'vehicle_type'=>'lusso'],
        'commerciale'=>['label'=>'Commerciale molto grande', 'day'=>60, 'vehicle_type'=>'lusso'],
        'moto'=>['label'=>'Motocicli', 'day'=>15, 'vehicle_type'=>'moto'],
    ];

    public function __construct() {
        add_action('admin_menu', function () {
            add_submenu_page('gp-prenotazioni','Catalogo veicoli e tariffe','Catalogo veicoli','manage_options','gp-vehicle-catalog',[$this,'render']);
        }, 20); // Register after the parent menu, so WordPress generates the correct page hook.
        add_action('admin_post_gp_save_vehicle',[$this,'save']);
        add_action('admin_post_gp_save_public_tariffs',[$this,'save_rates']);
    }

    public static function tariffs() {
        $rates=self::TARIFFS;
        foreach ((array)get_option(self::RATE_OPTION,[]) as $key=>$price) {
            if (isset($rates[$key]) && is_numeric($price) && is_finite((float)$price) && $price>=0 && $price<=9999.99) $rates[$key]['day']=(float)$price;
        }
        return $rates;
    }

    public static function rows() {
        $base=json_decode(file_get_contents(GP_PLUGIN_DIR.'assets/vehicle-catalog.json'),true);
        $rows=[];
        foreach (is_array($base)?$base:[] as $row) $rows[$row['id']]=$row;
        foreach ((array)get_option(self::OPTION,[]) as $id=>$override) {
            if (!is_array($override) || ($override['id']??'')!==$id) continue;
            // Old admin overrides did not have tariff keys. They cannot silently restore old bands.
            $row=array_merge($rows[$id]??[], $override);
            $row['tariff_key']=$override['tariff_key']??($rows[$id]['tariff_key']??'');
            $row['seven_tariff_key']=$override['seven_tariff_key']??'posti_7';
            $rows[$id]=$row;
        }
        uasort($rows,fn($a,$b)=>strnatcasecmp($a['brand'].' '.$a['model'].' '.$a['variant'],$b['brand'].' '.$b['model'].' '.$b['variant']));
        return $rows;
    }

    public static function public_rows() {
        $result=[];
        foreach(self::rows() as $row) {
            if(empty($row['enabled']) || !isset(self::TARIFFS[$row['tariff_key']??''])) continue;
            // Measurements, historical flags and internal category names never enter the public page.
            $result[]=array_intersect_key($row,array_flip(['id','brand','model','variant','tariff_key','seven_tariff_key','max_seats','min_seats','configuration_tariffs']));
        }
        return $result;
    }

    public static function version() {
        return substr(hash('sha256',wp_json_encode([self::public_rows(),self::tariffs()])),0,20);
    }

    public static function resolve($row,$seats) {
        $key=$row['tariff_key']??'';
        if(empty($row['enabled']) || !isset(self::TARIFFS[$key]) || $key==='moto') throw new InvalidArgumentException('Modello non disponibile. Ricarica la pagina.');
        if (isset($row['configuration_tariffs'])) {
            $choices=$row['configuration_tariffs'];
            if(count($choices)===1) $key=reset($choices);
            elseif(isset($choices[$seats])) $key=$choices[$seats];
            else throw new InvalidArgumentException('Seleziona una configurazione disponibile per questo modello.');
            if(!isset(self::TARIFFS[$key]) || $key==='moto') throw new InvalidArgumentException('Tariffa da verificare: contattaci su WhatsApp.');
            return array_merge(self::tariffs()[$key],['key'=>$key]);
        }
        if(($row['max_seats']??0)>=7) {
            if(!in_array($seats,['base','7','8-9'],true)) throw new InvalidArgumentException('Seleziona i posti omologati del veicolo.');
            $min=(int)($row['min_seats']??0);
            if($min>=8 && $seats!=='8-9') throw new InvalidArgumentException('Questa voce identifica una navetta da 8 o 9 posti.');
            if($min===7 && $seats==='base') throw new InvalidArgumentException('Questa versione ha almeno 7 posti.');
            if($seats==='8-9') {
                if($row['max_seats']<8) throw new InvalidArgumentException('Configurazione posti non disponibile per questo modello.');
                $key='posti_8_9';
            } elseif($seats==='7') {
                $key=$row['seven_tariff_key']??'posti_7';
                if(!isset(self::TARIFFS[$key]) || $key==='moto') throw new InvalidArgumentException('Tariffa da verificare: contattaci su WhatsApp.');
            }
        }
        $tariff=self::tariffs()[$key];
        return array_merge($tariff,['key'=>$key]);
    }

    public static function booking_input($input) {
        $mode=GP_Validation::text($input,'vehicle_selection',20,true);
        if(!in_array($mode,['catalog','moto'],true)) throw new InvalidArgumentException('Per un veicolo non conosciuto contattaci su WhatsApp per continuare la prenotazione.');
        if(!hash_equals(self::version(),GP_Validation::text($input,'catalog_version',20,true))) throw new InvalidArgumentException('Il catalogo veicoli è stato aggiornato. Ricarica la pagina e verifica il preventivo.');
        if($mode==='catalog') {
            $id=GP_Validation::text($input,'catalog_vehicle_id',64,true);
            $rows=self::rows();
            if(!isset($rows[$id])) throw new InvalidArgumentException('Modello non disponibile. Ricarica la pagina.');
            $row=$rows[$id];
            $tariff=self::resolve($row,GP_Validation::text($input,'catalog_seats',10));
            $model=trim($row['brand'].' '.$row['model'].' '.$row['variant']);
            $input['model']=function_exists('mb_substr')?mb_substr($model,0,50):substr($model,0,50);
        } else {
            $tariff=array_merge(self::tariffs()['moto'],['key'=>'moto']);
            $input['model']='Motociclo';
        }
        if(GP_Validation::text($input,'catalog_tariff_key',32,true)!==$tariff['key'] || GP_Validation::text($input,'vehicle_type',20,true)!==$tariff['vehicle_type']) throw new InvalidArgumentException('La tariffa non corrisponde al modello scelto. Ricarica la pagina e verifica il preventivo.');
        $input['_catalog_tariff']=$tariff;
        $input['model']=wp_slash($input['model']);
        return $input;
    }

    private static function require_admin($nonce) {
        if(!current_user_can('manage_options')) wp_die('Accesso negato.','',['response'=>403]);
        check_admin_referer($nonce);
    }

    private static function redirect_saved() {
        wp_safe_redirect(admin_url('admin.php?page=gp-vehicle-catalog&saved=1'));exit;
    }

    public function save_rates() {
        self::require_admin('gp_save_public_tariffs');
        try {
            $rates=[];
            foreach(self::TARIFFS as $key=>$value) {
                $price=str_replace(',','.',GP_Validation::text($_POST,'rate_'.$key,8,true));
                if(!preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D',$price) || (float)$price>9999.99) throw new InvalidArgumentException('Tariffa non valida.');
                $rates[$key]=number_format((float)$price,2,'.','');
            }
            update_option(self::RATE_OPTION,$rates,false);
            self::redirect_saved();
        } catch(InvalidArgumentException $e) {wp_die(esc_html($e->getMessage()),'Tariffe',['response'=>400,'back_link'=>true]);}
    }

    public function save() {
        self::require_admin('gp_save_vehicle');
        try {
            $rows=self::rows();$id=GP_Validation::text($_POST,'vehicle_id',64);
            if($id!=='' && !isset($rows[$id])) throw new InvalidArgumentException('Veicolo non trovato.');
            $current=$rows[$id]??[];
            if($id==='') $id='custom-'.wp_generate_uuid4();
            $key=GP_Validation::text($_POST,'tariff_key',32);
            $seven=GP_Validation::text($_POST,'seven_tariff_key',32);
            if(($key!=='' && (!isset(self::TARIFFS[$key]) || $key==='moto')) || ($seven!=='' && (!isset(self::TARIFFS[$seven]) || $seven==='moto'))) throw new InvalidArgumentException('Tariffa non valida.');
            $max=GP_Validation::text($_POST,'max_seats',1,true);
            $min=GP_Validation::text($_POST,'min_seats',1,true);
            if(!in_array($max,['0','5','6','7','8','9'],true) || !in_array($min,['0','7','8','9'],true) || (int)$min>(int)$max) throw new InvalidArgumentException('Numero posti non valido.');
            $row=array_merge($current,['id'=>$id,'brand'=>GP_Validation::text($_POST,'brand',60,true),'model'=>GP_Validation::text($_POST,'model',80,true),'variant'=>GP_Validation::text($_POST,'variant',100),'tariff_key'=>$key,'seven_tariff_key'=>$seven,'max_seats'=>(int)$max,'min_seats'=>(int)$min,'admin_notes'=>GP_Validation::text($_POST,'admin_notes',2000),'enabled'=>isset($_POST['enabled']) && $key!=='']);
            if(isset($_POST['configuration_form'])) {
                $choices=[];
                if($key!=='') $choices['base']=$key;
                if(empty($_POST['flat_price'])) {
                    if($seven!=='') $choices['7']=$seven;
                    $eight=GP_Validation::text($_POST,'eight_tariff_key',32);
                    if($eight!=='' && (!isset(self::TARIFFS[$eight]) || $eight==='moto')) throw new InvalidArgumentException('Tariffa non valida.');
                    if($eight!=='') $choices['8-9']=$eight;
                }
                if(!$choices && isset($_POST['enabled'])) throw new InvalidArgumentException('Indica almeno una tariffa o disattiva il modello.');
                $row['configuration_tariffs']=$choices;
                $row['tariff_key']=$choices?reset($choices):'';
                $row['enabled']=isset($_POST['enabled']) && count($choices)>0;
            } elseif(isset($row['configuration_tariffs']) && count($row['configuration_tariffs'])===1) $row['configuration_tariffs']=['base'=>$key];
            $overrides=(array)get_option(self::OPTION,[]);$overrides[$id]=$row;update_option(self::OPTION,$overrides,false);
            self::redirect_saved();
        } catch(InvalidArgumentException $e) {wp_die(esc_html($e->getMessage()),'Catalogo veicoli',['response'=>400,'back_link'=>true]);}
    }

    private static function tariff_options($selected,$empty=false) {
        if($empty) echo '<option value="">Da verificare / solo WhatsApp</option>';
        foreach(self::tariffs() as $key=>$r) {
            if($key==='moto') continue;
            echo '<option value="'.esc_attr($key).'"'.selected($selected,$key,false).'>'.esc_html($r['label'].' — € '.number_format($r['day'],2,',','.').'/notte').'</option>';
        }
    }

    public function render() {
        if(!current_user_can('manage_options')) wp_die('Accesso negato.');
        $rows=self::rows();$rates=self::tariffs();
        $edit=sanitize_text_field(wp_unslash($_GET['edit']??''));$new=isset($_GET['new']);
        echo '<div class="wrap"><h1>Catalogo veicoli e tariffe</h1><p>Prezzi pubblici assegnati dal modello. Lunghezze e segnalazioni restano riservate al personale. Il software non viene aggiornato in questa fase.</p>';
        if(isset($_GET['saved'])) echo '<div class="notice notice-success"><p>Modifiche salvate. Le prenotazioni già inserite conservano la propria tariffa giornaliera.</p></div>';
        if($new || isset($rows[$edit])) {
            $r=array_merge(['id'=>'','brand'=>'','model'=>'','variant'=>'','tariff_key'=>'','seven_tariff_key'=>'posti_7','max_seats'=>0,'min_seats'=>0,'enabled'=>true,'admin_notes'=>''],$rows[$edit]??[]);
            echo '<h2>'.($new?'Aggiungi veicolo':'Modifica veicolo').'</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="gp_save_vehicle"><input type="hidden" name="vehicle_id" value="'.esc_attr($r['id']).'">';wp_nonce_field('gp_save_vehicle');
            if(!empty($r['review_notes'])) echo '<p><strong>Da rivedere:</strong> '.esc_html($r['review_notes']).'</p>';
            $choices=$r['configuration_tariffs']??null;
            if($choices!==null) { $r['tariff_key']=$choices['base']??(count($choices)===1?reset($choices):'');$r['seven_tariff_key']=count($choices)>1?($choices['7']??''):'';$r['eight_tariff_key']=count($choices)>1?($choices['8-9']??''):''; }
            else $r['eight_tariff_key']=($r['max_seats']>=8)?'posti_8_9':'';
            echo '<input type="hidden" name="configuration_form" value="1"><p><label><input type="checkbox" name="flat_price" value="1"'.checked($choices!==null?count($choices)===1:$r['max_seats']<7,true,false).'> Prezzo unico: nessuna scelta dei posti sul sito (usa solo la tariffa base)</label></p><p>Lascia vuote le configurazioni non disponibili: non verranno proposte al cliente.</p>';
            echo '<table class="form-table">';
            foreach(['brand'=>'Marca','model'=>'Modello','variant'=>'Versione / carrozzeria'] as $key=>$label) echo '<tr><th><label for="gp-'.$key.'">'.$label.'</label></th><td><input class="regular-text" id="gp-'.$key.'" name="'.$key.'" value="'.esc_attr($r[$key]).'" maxlength="'.(['brand'=>60,'model'=>80,'variant'=>100][$key]).'" '.($key!=='variant'?'required':'').'></td></tr>';
            foreach(['tariff_key'=>'Tariffa base','seven_tariff_key'=>'Tariffa versione 7 posti','eight_tariff_key'=>'Tariffa versione 8 / 9 posti'] as $key=>$label) {
                echo '<tr><th><label for="gp-'.$key.'">'.$label.'</label></th><td><select id="gp-'.$key.'" name="'.$key.'">';self::tariff_options($r[$key]??'',true);echo '</select></td></tr>';
            }
            echo '<tr><th>Posti massimi della famiglia</th><td><select name="max_seats">';
            foreach([0=>'Non documentati',5=>'Fino a 5',6=>'Fino a 6',7=>'Fino a 7',8=>'Fino a 8',9=>'Fino a 9'] as $v=>$label) echo '<option value="'.$v.'"'.selected($r['max_seats'],$v,false).'>'.$label.'</option>';
            echo '</select></td></tr><tr><th>Versione esclusivamente da</th><td><select name="min_seats">';
            foreach([0=>'Nessun minimo specificato',7=>'7 posti',8=>'8 posti',9=>'9 posti'] as $v=>$label) echo '<option value="'.$v.'"'.selected($r['min_seats'],$v,false).'>'.$label.'</option>';
            echo '</select></td></tr><tr><th>Note riservate al personale</th><td><textarea name="admin_notes" rows="4" class="large-text" maxlength="2000">'.esc_textarea($r['admin_notes']).'</textarea></td></tr><tr><th>Disponibilità</th><td><label><input type="checkbox" name="enabled" value="1"'.checked($r['enabled'],true,false).'> Mostra sul sito</label></td></tr></table>';
            submit_button('Salva veicolo');echo '</form><p><a href="'.esc_url(admin_url('admin.php?page=gp-vehicle-catalog')).'">Torna al catalogo</a></p>';
        } else {
            echo '<details><summary style="font-size:18px;cursor:pointer;padding:12px 0">Modifica tariffe a notte</summary><p>Fasce iniziali, solo interne: A ≤ 4,15 m; B oltre 4,15 fino a 4,40 m; C oltre 4,40 m. I modelli possono essere riassegnati liberamente. Le tariffe orarie e le categorie delle prenotazioni manuali restano indipendenti.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="gp_save_public_tariffs">';wp_nonce_field('gp_save_public_tariffs');
            foreach($rates as $key=>$r) echo '<label style="display:inline-block;margin:8px 18px 8px 0">'.esc_html($r['label']).'<br><input name="rate_'.$key.'" type="number" min="0" max="9999.99" step="0.01" value="'.esc_attr($r['day']).'" required> €/notte</label>';
            submit_button('Salva tariffe pubbliche');echo '</form></details>';
            $query=sanitize_text_field(wp_unslash($_GET['q']??''));$filter=sanitize_text_field(wp_unslash($_GET['review']??''));$band=sanitize_text_field(wp_unslash($_GET['band']??''));
            echo '<p><a class="button button-primary" href="'.esc_url(admin_url('admin.php?page=gp-vehicle-catalog&new=1')).'">Aggiungi veicolo</a></p><form method="get"><input type="hidden" name="page" value="gp-vehicle-catalog"><input type="search" name="q" placeholder="Marca, modello o versione" value="'.esc_attr($query).'"><select name="band"><option value="">Tutte le tariffe</option>';self::tariff_options($band);
            echo '</select><select name="review"><option value="">Tutte le segnalazioni</option>';
            foreach(['borderline'=>'Vicini alle soglie','old'=>'Fine produzione entro 2018 (documentata)','generation'=>'Generazioni vecchie da distinguere','uncertain'=>'Produzione / misura da verificare','seats'=>'Possibili 7+ posti'] as $value=>$label) echo '<option value="'.$value.'"'.selected($filter,$value,false).'>'.$label.'</option>';
            echo '</select><button class="button">Filtra</button></form><p>Le segnalazioni non applicano sconti automatici. I dati tecnici non sono visibili ai clienti.</p><table class="widefat striped"><thead><tr><th>Marca / modello</th><th>Tariffa base / 7 posti</th><th>Segnalazioni interne</th><th>Visibile</th><th></th></tr></thead><tbody>';
            foreach($rows as $r) {
                if($query!=='' && stripos($r['brand'].' '.$r['model'].' '.$r['variant'],$query)===false) continue;
                if($band!=='' && ($r['tariff_key']??'')!==$band) continue;
                if($filter==='borderline' && empty($r['borderline'])) continue;
                if($filter==='old' && ($r['production_status']??'')!=='confirmed_old') continue;
                if($filter==='generation' && ($r['production_status']??'')!=='generation_review') continue;
                if($filter==='uncertain' && !in_array($r['production_status']??'unknown',['candidate_old','unknown'],true) && !empty($r['length_reference_mm'])) continue;
                if($filter==='seats' && ($r['max_seats']??0)<7) continue;
                $price=isset($rates[$r['tariff_key']??''])?'€ '.number_format($rates[$r['tariff_key']]['day'],2,',','.').'/notte':'Da verificare / WhatsApp';
                if(!isset($r['configuration_tariffs']) && ($r['max_seats']??0)>=7) $price.=' · 7 posti: € '.number_format($rates[$r['seven_tariff_key']??'posti_7']['day'],2,',','.');
                if(isset($r['configuration_tariffs']) && count($r['configuration_tariffs'])>1) { $parts=[];foreach($r['configuration_tariffs'] as $configuration=>$rate) $parts[]=($configuration==='base'?'Base':$configuration.' posti').': € '.number_format($rates[$rate]['day'],2,',','.');$price=implode(' · ',$parts); }
                echo '<tr><td><strong>'.esc_html($r['brand'].' '.$r['model']).'</strong><br>'.esc_html($r['variant']).'</td><td>'.esc_html($price).'</td><td>'.esc_html($r['review_notes']??'Produzione non verificata').(!empty($r['admin_notes'])?'<br>'.esc_html($r['admin_notes']):'').'</td><td>'.(!empty($r['enabled'])?'Sì':'No').'</td><td><a class="button" href="'.esc_url(add_query_arg(['page'=>'gp-vehicle-catalog','edit'=>$r['id']],admin_url('admin.php'))).'">Modifica</a></td></tr>';
            }
            echo '</tbody></table>';
        }
        echo '</div>';
    }
}
