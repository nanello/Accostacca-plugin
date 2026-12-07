(function (root) {
    'use strict';
    const dateUTC = value => {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) return null;
        const [y,m,d]=value.split('-').map(Number), date=new Date(Date.UTC(y,m-1,d));
        return date.toISOString().slice(0,10)===value ? date : null;
    };
    function easter(year) {
        const floor=Math.floor,a=year%19,b=floor(year/100),c=year%100,d=floor(b/4),e=b%4;
        const f=floor((b+8)/25),g=floor((b-f+1)/3),h=(19*a+b-d-g+15)%30;
        const i=floor(c/4),k=c%4,l=(32+2*e+2*i-h-k)%7,m=floor((a+11*h+22*l)/451),v=h+l-7*m+114;
        return `${year}-${String(floor(v/31)).padStart(2,'0')}-${String(v%31+1).padStart(2,'0')}`;
    }
    function nextDay(date, amount=1) {
        const value=dateUTC(date); if (!value) return '';
        value.setUTCDate(value.getUTCDate()+amount); return value.toISOString().slice(0,10);
    }
    function reason(date, time, rules) {
        const day=dateUTC(date);
        if (!day || !/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(time || '')) return null;
        const [h,m]=time.split(':').map(Number), minutes=h*60+m;
        if (minutes<=rules.night_close) return rules.early_days.includes(nextDay(date,-1).slice(5)) ? 'early_closing_previous' : null;
        if (minutes<rules.open) return 'night';
        const md=date.slice(5);
        if (rules.early_days.includes(md)) return minutes>=rules.early_close ? 'early_closing' : null;
        const easterDay=easter(day.getUTCFullYear());
        const holiday=day.getUTCDay()===0 || rules.holidays.includes(md) || date===easterDay || date===nextDay(easterDay);
        return holiday && minutes>=rules.break_start && minutes<rules.break_end ? 'holiday_break' : null;
    }
    function evaluate(booking, rules) {
        const warnings=[];
        for (const [event,suffix] of [['arrival','in'],['departure','out']]) {
            const date=booking['date_'+suffix] || '',time=(booking['time_'+suffix] || '').slice(0,5),why=reason(date,time,rules);
            if (why) warnings.push({event,date,time,reason:why});
        }
        return warnings;
    }
    function lines(warnings,lang,rules) {
        const text=rules.text[lang==='en'?'en':'it'];
        const valid=warnings.filter(w=>text[w.event]&&text[w.reason]);
        const events=valid.map(w=>`${text[w.event]}: ${w.date.slice(8,10)}/${w.date.slice(5,7)}/${w.date.slice(0,4)} ${w.time}.`);
        return events.concat([...new Set(valid.map(w=>text[w.reason]))]);
    }
    function dailyExcess(date, arrivalMinutes, departureMinutes, rules) {
        const freeUntil = arrivalMinutes < 660 ? 660 : arrivalMinutes + 60;
        let minutes = Math.max(0, departureMinutes - freeUntil);
        if (reason(date, '15:00', rules) === 'holiday_break') {
            minutes -= Math.max(0, Math.min(departureMinutes, rules.break_end) - Math.max(freeUntil, rules.break_start));
        }
        const hours = Math.ceil(minutes / 60);
        return {hours, cost: Math.min(hours * 2, 10), freeUntil};
    }
    root.GPBookingHours={easter,nextDay,reason,evaluate,lines,dailyExcess};
    if (typeof module!=='undefined' && module.exports) module.exports=root.GPBookingHours;
})(typeof window!=='undefined'?window:globalThis);
