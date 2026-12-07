<?php
/** Offline WordPress-contract tests. No database, email transport or external HTTP. */
if (PHP_SAPI!=='cli') exit;
define('ABSPATH',__DIR__.'/stub/');define('DAY_IN_SECONDS',86400);define('HOUR_IN_SECONDS',3600);
define('ARRAY_A','ARRAY_A');
$options=['gp_db_version'=>'3.2.0','admin_email'=>'administrator@example.invalid'];$hooks=[];$localized=[];$checks=0;
function get_option($key,$default=false){global $options;return $options[$key]??$default;}
function update_option($key,$value,$autoload=false){global $options;$options[$key]=$value;return true;}
function add_action($name,$callback,...$args){global $hooks;$hooks[$name][]=$callback;}
function add_filter($name,$callback,...$args){add_action($name,$callback,...$args);}
function add_shortcode(...$args){}
function register_activation_hook(...$args){}
function plugin_dir_path($path){return dirname($path).'/';}
function plugin_dir_url($path){return 'https://parking.example.invalid/wp-content/plugins/accosta-cca-plugin/';}
function wp_next_scheduled(...$args){return 1;}
function wp_schedule_event(...$args){throw new RuntimeException('Unexpected scheduling');}
function wp_schedule_single_event(...$args){return true;}
function current_user_can(...$args){return $GLOBALS['can_manage']??true;}
function check_admin_referer(...$args){if(isset($GLOBALS['valid_nonce']) && !$GLOBALS['valid_nonce'])throw new RuntimeException('Invalid nonce');}
function is_user_logged_in(){return true;}
function wp_create_nonce($action){return 'test-nonce';}
function wp_nonce_field(...$args){}
function submit_button(...$args){}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function esc_attr($s){return esc_html($s);}
function esc_js($s){return addslashes($s);}
function sanitize_text_field($s){return trim(strip_tags((string)$s));}
function sanitize_email($s){return filter_var($s,FILTER_SANITIZE_EMAIL);}
function is_email($s){return (bool)filter_var($s,FILTER_VALIDATE_EMAIL);}
function wp_unslash($s){return $s;}
function wp_parse_url($s){return parse_url($s);}
function esc_url_raw($s,$protocols=['https','http','mailto']){$scheme=parse_url($s,PHP_URL_SCHEME);return $s && in_array($scheme,$protocols,true)?$s:'';}
function esc_url($s){return esc_attr(esc_url_raw($s));}
function home_url($path=''){return 'https://parking.example.invalid'.$path;}
function admin_url($path=''){return home_url('/wp-admin/'.$path);}
function site_url($path=''){return home_url('/'.$path);}
function get_permalink(){return home_url('/parking/');}
function wp_json_encode($value,$flags=0){return json_encode($value,$flags);}
function wp_date($format){return date($format);}
function wp_enqueue_style(...$args){}
function wp_enqueue_script(...$args){}
function wp_add_inline_script(...$args){}
function wp_localize_script($handle,$name,$data){global $localized;$localized[$name]=$data;}
function __($s,...$args){return $s;}
function apply_filters($name,$value,...$args){return $value;}
function wp_die($message,...$args){throw new RuntimeException($message);}
function wp_mail(...$args){throw new RuntimeException('Email transport must not be used by offline tests');}
function wp_remote_post(...$args){throw new RuntimeException('External HTTP must not be used');}
class TestDB {
    public $prefix='test_';public $records=[];public $insert_id=0;
    function get_var(...$args){return null;}
    function get_row(...$args){global $booking;return $booking;}
    function prepare($sql,...$args){return $sql;}
    function insert($table,$row){$this->records[]=[$table,$row];$this->insert_id++;return 1;}
}
$wpdb=new TestDB();require dirname(__DIR__).'/plugin/accosta-cca-plugin/accosta-cca-plugin.php';
function check($condition,$message){global $checks;if(!$condition)throw new RuntimeException($message);$checks++;}
function invalid($input){try{AC_Brand::validate($input);return false;}catch(InvalidArgumentException $e){return true;}}
check(isset($hooks['admin_post_accosta_company']),'Settings save hook registered');
check(AC_Brand::get('name')==='Accosta ccà','Neutral default identity');
check(AC_Brand::get('notification_email')==='administrator@example.invalid','Notifications use local WP administrator');
check(AC_Brand::get('address')==='' && AC_Brand::contact_url()==='','No preconfigured address or public contact');
check(!array_key_exists('notification_email',AC_Brand::public_values()),'Private notification address not published in frontend configuration');
check(invalid(['name'=>'Test','whatsapp'=>'123']),'Invalid WhatsApp rejected');
check(invalid(['name'=>'Test','review_url'=>'javascript:alert(1)']),'Unsafe review URL rejected');
check(invalid(['name'=>"Test\r\nInjected: header"]),'Header injection rejected');
check(invalid(['name'=>'Test','notification_email'=>'invalid']),'Invalid notification address rejected');
check(invalid(['name'=>'Test','maps_url'=>'https://name:password@example.invalid/']),'URL userinfo rejected');
$before_options=$options;$GLOBALS['can_manage']=false;
try{AC_Brand::save();throw new LogicException('Unauthorized save succeeded');}catch(RuntimeException $e){check($options===$before_options,'Unauthorized settings save rejected');}
$GLOBALS['can_manage']=true;$GLOBALS['valid_nonce']=false;
try{AC_Brand::save();throw new LogicException('Invalid nonce accepted');}catch(RuntimeException $e){check($options===$before_options,'Invalid nonce rejected before saving');}
$GLOBALS['valid_nonce']=true;
$booking=['id'=>1,'code'=>'GP-2026-TEST000001','name'=>'Cliente Test','email'=>'client@example.invalid','phone'=>'+391234567890','model'=>'Test','plate'=>'AB123CD','parking_type'=>'daily','vehicle_type'=>'piccola','date_in'=>'2026-12-01','time_in'=>'10:00','date_out'=>'2026-12-03','time_out'=>'10:00','price'=>'50.00','price_details'=>'2 giornate','status'=>'pagato','language'=>'it'];
$booking['privacy']='1';
$closure=GP_Email::closure_email_html($booking);
check(strpos($closure,'Accosta ccà')!==false && strpos($closure,'TORNA5-')!==false,'Neutral coupon mail retains voucher');
check(strpos($closure,'Lascia una recensione')===false,'Review action omitted without configured URL');
check(strpos($closure,'administrator@example.invalid')===false,'WP administrator address absent from customer footer');
$form=gp_shortcode_booking();check(strpos($form,'{{accosta_')===false,'No unresolved tokens in default booking form');
check(strpos($form,'accosta-logo.png')!==false,'Bundled neutral logo on frontend');
$options['accosta_company']=AC_Brand::validate(['name'=>'Parcheggio "Test" & Figli','address'=>'Via Test 1','phone'=>'0123456789','whatsapp'=>'+391234567890','contact_email'=>'public@example.invalid','notification_email'=>'staff@example.invalid','services_url'=>'https://parking.example.invalid/services','maps_url'=>'https://parking.example.invalid/map','review_url'=>'https://parking.example.invalid/review']);
$closure=GP_Email::closure_email_html($booking,AC_Brand::get('review_url'));
check(strpos($closure,'Parcheggio &quot;Test&quot; &amp; Figli')!==false,'Configured name escaped in HTML');
check(strpos($closure,'Via Test 1')!==false && strpos($closure,'0123456789')!==false,'Configured address and phone in closure');
check(strpos($closure,'https://parking.example.invalid/review')!==false,'Configured review target');
check(strpos($closure,'staff@example.invalid')===false && strpos($closure,'administrator@example.invalid')===false,'Notification recipient never exposed to customers');
$link=GP_Email::whatsapp_url($booking);parse_str(parse_url($link,PHP_URL_QUERY),$query);
check(strpos($query['text'],'Parcheggio "Test" & Figli')!==false && strpos($query['text'],"\n\n")!==false,'WhatsApp message uses current company and real line breaks');
check(strpos($query['text'],'Via Test 1')!==false && strpos($query['text'],'/services')!==false,'WhatsApp includes configured contacts');
$form=gp_shortcode_booking();check(strpos($form,'Parcheggio &quot;Test&quot; &amp; Figli')!==false,'Configured name in form');
check($localized['GP_BRAND']['name']==='Parcheggio "Test" & Figli' && !isset($localized['GP_BRAND']['sender_email']),'Safe frontend company configuration');
GP_Email::booking_confirmed($booking,true,'test-message');check(count($wpdb->records)===2,'Customer and staff confirmations queued');
check($wpdb->records[0][1]['recipient']==='client@example.invalid' && $wpdb->records[1][1]['recipient']==='staff@example.invalid','Correct independent recipients');
foreach($wpdb->records as [$table,$record]){
    check(strpos($record['body'],'{{accosta_')===false,'No unresolved mail placeholders');
    check(strpos($record['subject'],'{{accosta_')===false,'No unresolved subject placeholders');
    check(in_array('X-Accosta-Plugin: booking',json_decode($record['headers'],true),true),'Only plugin emails carry transport marker');
}
$rental=new GP_Rental_Request();$rental_form=$rental->render_form();check(strpos($rental_form,'{{accosta_')===false,'Rental form uses configured contact details');
$verify=(new GP_Verify())->render_verify_page([]);check(strpos($verify,'{{accosta_')===false,'Verification page uses current contact configuration');
class TestMailer {
    public $From='wordpress@example.invalid';public $Sender='';public $FromName='WordPress';public $CharSet='';public $Body='plain';public $html=false;public $own=false;
    function getCustomHeaders(){return $this->own?[['X-Accosta-Plugin','booking']]:[];}
    function isHTML($value){$this->html=$value;}
}
$mailer=new TestMailer();$handler=new GP_Email();$handler->force_from_address($mailer);check($mailer->FromName==='WordPress','Other WordPress mail untouched');
$mailer->own=true;$handler->force_from_address($mailer);check($mailer->From==='wordpress@example.invalid' && $mailer->Sender==='','Default transport sender preserved');
$options['accosta_company']['sender_email']='sender@example.invalid';$handler->force_from_address($mailer);check($mailer->From==='sender@example.invalid' && $mailer->html,'Explicit configured sender applied only to plugin email');
foreach (['moto'=>15,'piccola'=>25,'grande'=>30,'lusso'=>50] as $category=>$daily){$input=array_merge($booking,['vehicle_type'=>$category,'date_out'=>'2026-12-02','time_out'=>'18:00']);$calculated=GP_Validation::booking($input,true,true,true);check((float)$calculated['price']===$daily+10.0,'Daily tariff/excess cap unchanged: '.$category);}
if(isset($argv[1]))file_put_contents($argv[1],$form.$rental_form.$verify);
echo json_encode(['ok'=>true,'checks'=>$checks,'transport'=>'mocked','database'=>'mocked'],JSON_PRETTY_PRINT).PHP_EOL;
