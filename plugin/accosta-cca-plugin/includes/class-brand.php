<?php
if (!defined('ABSPATH')) exit;

/** Company identity belongs to this WordPress installation, never to the source repository. */
class AC_Brand {
    public static function defaults() {
        return ['name'=>'Accosta ccà','address'=>'','phone'=>'','whatsapp'=>'','contact_email'=>'',
            'notification_email'=>'','sender_email'=>'','services_url'=>'','maps_url'=>'','review_url'=>'','logo_url'=>''];
    }
    public static function values() {
        $stored=get_option('accosta_company',[]);
        return array_merge(self::defaults(),is_array($stored)?array_intersect_key($stored,self::defaults()):[]);
    }
    public static function get($key) {
        $value=self::values()[$key]??'';
        if ($key==='notification_email' && !$value) return sanitize_email(get_option('admin_email',''));
        if ($key==='logo_url' && !$value) return GP_PLUGIN_URL.'assets/accosta-logo.png';
        return (string)$value;
    }
    public static function contact_url($message='') {
        $number=preg_replace('/\D/','',self::get('whatsapp'));
        if ($number) return 'https://wa.me/'.$number.($message!==''?'?text='.rawurlencode($message):'');
        $email=self::get('contact_email');
        return $email?'mailto:'.$email.($message!==''?'?body='.rawurlencode($message):''):'';
    }
    public static function public_values() {
        return ['name'=>self::get('name'),'phone'=>self::get('phone'),'contact_url'=>self::contact_url(),
            'is_whatsapp'=>self::get('whatsapp')!=='','logo_url'=>self::get('logo_url')];
    }
    public static function render($text,$html=true) {
        $map=[];
        foreach (array_keys(self::defaults()) as $key) {
            $value=self::get($key);
            $map['{{accosta_'.$key.'}}']=$html?esc_html($value):$value;
        }
        $map['{{accosta_contact_url}}']=$html?esc_url(self::contact_url()):self::contact_url();
        $text=strtr((string)$text,$map);
        // Optional maps/services/contact buttons must not become links to the current page.
        if ($html) $text=preg_replace('~<a\b[^>]*\bhref=["\']\s*["\'][^>]*>.*?</a>~is','',$text);
        return $text;
    }
    public static function validate($input) {
        if (!is_array($input)) throw new InvalidArgumentException('Dati aziendali non validi.');
        $output=self::defaults();
        foreach ($output as $key=>$_) {
            if (isset($input[$key]) && !is_string($input[$key])) throw new InvalidArgumentException('Campo non valido: '.$key);
            $value=trim((string)($input[$key]??''));
            if (strlen($value)>1000 || preg_match('/[\r\n]/',$value)) throw new InvalidArgumentException('Campo troppo lungo o non valido: '.$key);
            if (substr($key,-4)==='_url') {
                $clean=esc_url_raw($value,['https','http']);$parts=$clean?wp_parse_url($clean):[];
                if ($value && (!$clean || empty($parts['host']) || !empty($parts['user']) || !empty($parts['pass']))) throw new InvalidArgumentException('URL non valido: '.$key);
                $output[$key]=$clean;
            } elseif (strpos($key,'email')!==false) {
                if ($value && !is_email($value)) throw new InvalidArgumentException('Email non valida: '.$key);
                $output[$key]=$value?sanitize_email($value):'';
            } elseif ($key==='whatsapp') {
                $number=preg_replace('/\D/','',$value);
                if ($number && !preg_match('/^[1-9]\d{6,14}$/D',$number)) throw new InvalidArgumentException('WhatsApp: inserisci il prefisso internazionale, per esempio +39.');
                $output[$key]=$number;
            } else $output[$key]=sanitize_text_field($value);
        }
        if (!$output['name']) throw new InvalidArgumentException('Inserisci il nome dell’attività.');
        return $output;
    }
    public static function init() {
        add_action('admin_menu',static function(){add_submenu_page('gp-prenotazioni','Dati attività','Dati attività','manage_options','accosta-company',[__CLASS__,'page']);});
        add_action('admin_post_accosta_company',[__CLASS__,'save']);
    }
    public static function save() {
        if (!current_user_can('manage_options')) wp_die('Accesso negato.','',['response'=>403]);
        check_admin_referer('accosta_company');
        try {$value=self::validate(wp_unslash($_POST['company']??[]));}
        catch (InvalidArgumentException $e) {wp_die(esc_html($e->getMessage()),'Dati attività',['response'=>400,'back_link'=>true]);}
        update_option('accosta_company',$value,false);
        wp_safe_redirect(admin_url('admin.php?page=accosta-company&saved=1'));exit;
    }
    public static function page() {
        if (!current_user_can('manage_options')) return;
        $labels=['name'=>'Nome attività','address'=>'Indirizzo','phone'=>'Telefono pubblico','whatsapp'=>'WhatsApp pubblico (prefisso internazionale)',
            'contact_email'=>'Email di contatto pubblica (facoltativa)','notification_email'=>'Destinatario notifiche (vuoto = email amministratore WordPress)',
            'sender_email'=>'Mittente email (vuoto = configurazione posta di WordPress)','services_url'=>'Link servizi (facoltativo)',
            'maps_url'=>'Link mappa (facoltativo)','review_url'=>'Link recensioni Google (facoltativo)','logo_url'=>'URL logo (vuoto = logo Accosta ccà)'];
        echo '<div class="wrap"><h1>Accosta ccà — Dati attività</h1><p>Questi dati personalizzano modulo, notifiche e messaggi. Non modificano le tariffe o le prenotazioni.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        wp_nonce_field('accosta_company');echo '<input type="hidden" name="action" value="accosta_company"><table class="form-table">';
        foreach ($labels as $key=>$label) echo '<tr><th><label for="ac-'.$key.'">'.esc_html($label).'</label></th><td><input class="regular-text" id="ac-'.$key.'" name="company['.$key.']" type="'.(strpos($key,'email')!==false?'email':(substr($key,-4)==='_url'?'url':'text')).'" value="'.esc_attr(self::values()[$key]).'"></td></tr>';
        echo '</table>';submit_button('Salva dati attività');echo '</form></div>';
    }
}
