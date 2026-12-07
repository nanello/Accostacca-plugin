<?php
if (!defined('ABSPATH')) exit;

/** Operational access hours only; public theme opening-hour copy is independent. */
class GP_Hours {
    public static function config() {
        return [
            'open'=>330, 'night_close'=>30, 'break_start'=>810, 'break_end'=>1140, 'early_close'=>1080,
            'holidays'=>['01-01','01-06','04-25','05-01','06-02','08-15','10-04','11-01','12-08','12-25','12-26'],
            'early_days'=>['12-24','12-31'],
            'text'=>[
                'it'=>[
                    'title'=>"Hai selezionato un orario in cui siamo solitamente chiusi:",
                    'arrival'=>'Arrivo fuori orario', 'departure'=>'Partenza fuori orario',
                    'night'=>'Il garage è chiuso dopo le 00:30 e prima delle 05:30.',
                    'holiday_break'=>'La domenica e nei festivi il garage è chiuso dalle 13:30 alle 19:00.',
                    'early_closing'=>'Il 24 e il 31 dicembre il garage chiude alle 18:00 e riapre alle 05:30 del giorno successivo.',
                    'early_closing_previous'=>'Dopo la chiusura anticipata del giorno precedente, il garage riapre alle 05:30.',
                    'notice'=>'Puoi proseguire con la prenotazione. L’accesso fuori orario deve essere concordato con il garage e non è garantito dalla sola prenotazione.',
                    'received'=>'Prenotazione registrata — orario da concordare',
                    'subject'=>'[Accosta ccà] Prenotazione registrata — orario da concordare',
                ],
                'en'=>[
                    'title'=>'You have selected a time when we are usually closed:',
                    'arrival'=>'Arrival outside opening hours', 'departure'=>'Departure outside opening hours',
                    'night'=>'The garage is closed after 00:30 and before 05:30.',
                    'holiday_break'=>'On Sundays and holidays the garage is closed from 13:30 to 19:00.',
                    'early_closing'=>'On 24 and 31 December the garage closes at 18:00 and reopens at 05:30 the next day.',
                    'early_closing_previous'=>'Following the previous day’s early closure, the garage reopens at 05:30.',
                    'notice'=>'You can continue with your booking. Access outside opening hours must be arranged with the garage and is not guaranteed by the booking alone.',
                    'received'=>'Booking received — please arrange access time',
                    'subject'=>'[Accosta ccà] Booking received — please arrange access time',
                ],
            ],
        ];
    }

    /** Gregorian Easter, without requiring the optional PHP calendar extension. */
    public static function easter($year) {
        $a=$year%19; $b=intdiv($year,100); $c=$year%100; $d=intdiv($b,4); $e=$b%4;
        $f=intdiv($b+8,25); $g=intdiv($b-$f+1,3); $h=(19*$a+$b-$d-$g+15)%30;
        $i=intdiv($c,4); $k=$c%4; $l=(32+2*$e+2*$i-$h-$k)%7;
        $m=intdiv($a+11*$h+22*$l,451); $value=$h+$l-7*$m+114;
        return sprintf('%04d-%02d-%02d',$year,intdiv($value,31),$value%31+1);
    }

    public static function reason($date, $time) {
        try { $day=GP_Validation::date($date); $time=GP_Validation::time($time); }
        catch (InvalidArgumentException $e) { return null; }
        $rules=self::config();
        $minutes=(int)substr($time,0,2)*60+(int)substr($time,3,2);
        if ($minutes <= $rules['night_close']) {
            return in_array($day->modify('-1 day')->format('m-d'),$rules['early_days'],true) ? 'early_closing_previous' : null;
        }
        if ($minutes < $rules['open']) return 'night';
        $md=$day->format('m-d');
        if (in_array($md,$rules['early_days'],true)) return $minutes >= $rules['early_close'] ? 'early_closing' : null;
        $easter=GP_Validation::date(self::easter((int)$day->format('Y')));
        $holiday=$day->format('w')==='0' || in_array($md,$rules['holidays'],true)
            || $date===$easter->format('Y-m-d') || $date===$easter->modify('+1 day')->format('Y-m-d');
        return $holiday && $minutes >= $rules['break_start'] && $minutes < $rules['break_end'] ? 'holiday_break' : null;
    }

    public static function evaluate($booking) {
        $warnings=[];
        foreach (['arrival'=>'in','departure'=>'out'] as $event=>$suffix) {
            $date=$booking['date_'.$suffix] ?? ''; $time=substr($booking['time_'.$suffix] ?? '',0,5);
            $reason=self::reason($date,$time);
            if ($reason) $warnings[]=['event'=>$event,'date'=>$date,'time'=>$time,'reason'=>$reason];
        }
        return $warnings;
    }

    public static function text($lang='it') { return self::config()['text'][$lang==='en'?'en':'it']; }

    public static function lines($warnings,$lang='it') {
        $text=self::text($lang); $lines=[]; $reasons=[];
        foreach ($warnings as $warning) {
            if (!isset($text[$warning['event'] ?? ''],$text[$warning['reason'] ?? ''])) continue;
            $date=$warning['date'] ?? '';
            $display=preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date) ? substr($date,8,2).'/'.substr($date,5,2).'/'.substr($date,0,4) : '';
            $lines[]=$text[$warning['event']].': '.$display.' '.($warning['time'] ?? '').'.';
            $reasons[$warning['reason']]=$text[$warning['reason']];
        }
        return array_merge($lines,array_values($reasons));
    }

    public static function html($booking,$lang='it') {
        $lines=self::lines(self::evaluate($booking),$lang);
        if (!$lines) return '';
        $text=self::text($lang);
        $html='<div style="margin:16px 0;padding:14px;border:1px solid #b7791f;background:#fff7e5;color:#603d0c;border-radius:6px;line-height:1.6;"><strong>'.esc_html($text['title']).'</strong>';
        foreach ($lines as $line) $html.='<p style="margin:8px 0;">'.esc_html($line).'</p>';
        return $html.'<p style="margin:8px 0 0;">'.esc_html($text['notice']).'</p></div>';
    }
}
