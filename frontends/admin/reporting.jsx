import React, {useEffect, useState} from 'react';
import {SalesAnalytics} from './sales-analytics';
import {useLocale} from '../shared/locale';
import {useSearchParams} from 'react-router-dom';
import './reporting.css';
import {ProductReference} from './References';
import {formatDate,isTechnical} from './business-display.js';
import {Package,Tags,Layers,Globe2} from 'lucide-react';
import {metrics,readPreferences,savePreferences,toggleColumn,defaultPreferences} from './reporting-preferences.js';

const base = '/api/reporting/admin/analytics';
const initialFilters = () => {
    const now = new Date();
    const day = value => value.toISOString().slice(0, 10);
    return {
        from: day(new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), 1))),
        to: day(new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate() + 1))),
        group: 'day', currency: '', compareFrom: '', compareTo: '',
    };
};

export function Reporting({call}) {
    const {t, locale} = useLocale();
    const [location] = useSearchParams();
    const archive = location.get('archive');
    const [filters, setFilters] = useState(initialFilters);
    const [request, setRequest] = useState(filters);
    const [data, setData] = useState(null);
    const [taxonomy,setTaxonomy]=useState({brands:{},categories:{}});
    useEffect(()=>{let alive=true;Promise.allSettled(['brands','categories'].map(type=>call('/api/catalog/taxonomy/'+type))).then(results=>{if(alive)setTaxonomy(Object.fromEntries(results.map((result,i)=>[['brands','categories'][i],Object.fromEntries((result.status==='fulfilled'?result.value.items||[]:[]).map(row=>[row.id,row.name]))])))});return()=>{alive=false}},[call]);
    const [error, setError] = useState(null);
    const [loading, setLoading] = useState(true);
    const [downloading, setDownloading] = useState(false);
    const [preferences,setPreferences]=useState(()=>readPreferences(window.localStorage));
    const {metric,columns}=preferences;
    useEffect(()=>{savePreferences(window.localStorage,preferences)},[preferences]);
    const params = new URLSearchParams(Object.entries(request).filter(([, value]) => value)).toString();

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError(null);
        setData(null);
        call(base + '?' + params, {signal: controller.signal})
            .then(result => {if (!controller.signal.aborted) setData(result);})
            .catch(error => {if (!controller.signal.aborted) setError(error.message);})
            .finally(() => {if (!controller.signal.aborted) setLoading(false);});
        return () => controller.abort();
    }, [call, params]);

    async function download(path, filename) {
        setDownloading(true);
        setError(null);
        try {
            const file = await call(path, {responseType: 'blob'});
            const url = URL.createObjectURL(file);
            const link = document.createElement('a');
            link.href = url;
            link.download = filename;
            document.body.append(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch (error) {
            setError(error.message);
        } finally {
            setDownloading(false);
        }
    }

    const display = (row, field) => {
        if (row[field] == null) return '—';
        if (field === 'paidOrders') return new Intl.NumberFormat(locale).format(BigInt(row[field]));
        const formatter = new Intl.NumberFormat(locale, {style: 'currency', currency: row.currency});
        const scale = formatter.resolvedOptions().maximumFractionDigits;
        const raw = row[field].replace('-', '').padStart(scale + 1, '0');
        const sign = row[field].startsWith('-') ? '-' : '';
        const decimal = scale ? sign + raw.slice(0, -scale) + '.' + raw.slice(-scale) : sign + raw;
        return formatter.format(decimal);
    };
    const update = event => setFilters(previous => ({...previous, [event.target.name]: event.target.value}));

    const chartMax = ([...(data?.current?.series ?? []), ...(data?.comparison?.series ?? [])]).reduce((maxima, row) => {
        maxima.set(row.currency, Math.max(maxima.get(row.currency) ?? 1, Math.abs(Number(row[metric]) || 0)));
        return maxima;
    }, new Map());

    function period(period, label) {
        if (!period) return null;
        const currencies = [...new Set(period.series.map(row => row.currency))];
        return <section className="card reporting-period">
            <SalesAnalytics sales={period.sales} call={call}/><h2>{t(label)} <small>{formatDate(period.from,locale,false)} → {formatDate(period.to,locale,false)}</small></h2>
            {!period.series.length && <p>{t('reporting.empty')}</p>}
            {currencies.map(currency => {
                const rows = period.series.filter(row => row.currency === currency);
                const max = chartMax.get(currency);
                return <div key={currency}>
                    <h3>{currency}</h3>
                    <div className="reporting-chart" aria-label={t('reporting.' + metric)}>
                        {rows.map(row => <div key={formatDate(row.bucket,locale,false)} className="reporting-bar">
                            <span>{formatDate(row.bucket,locale,false)}</span>
                            <meter className={Number(row[metric]) < 0 ? 'reporting-negative' : undefined} min={0} max={max} value={Math.abs(Number(row[metric]) || 0)} aria-label={row.bucket + ' ' + display(row, metric)} />
                            <strong>{display(row, metric)}</strong>
                        </div>)}
                    </div>
                </div>;
            })}
            {!!period.series.length && <div className="reporting-table"><table>
                <thead><tr><th scope="col">{t('reporting.period')}</th><th scope="col">{t('reporting.currency')}</th>{columns.map(field => <th key={field} scope="col">{t('reporting.' + field)}</th>)}</tr></thead>
                <tbody>{period.series.map(row => <tr key={row.bucket + row.currency}><th scope="row">{formatDate(row.bucket,locale,false)}</th><td>{row.currency}</td>{columns.map(field => <td key={field}>{display(row, field)}</td>)}</tr>)}</tbody>
            </table></div>}
            <div className="reporting-rankings">
                {['products','brands','categories','countries'].map(section=>{const Icon={products:Package,brands:Tags,categories:Layers,countries:Globe2}[section];const rows=period[section]||[];const maxima=new Map();for(const row of rows)maxima.set(row.currency,Math.max(maxima.get(row.currency)||1,Number(row.units??row.paidOrders)||0));return <article className="reporting-ranking" key={section}><h3><Icon size={19}/>{t('reporting.'+section)}</h3>{!rows.length?<p>{t('reporting.empty')}</p>:<ol>{rows.map((row,index)=>{const count=Number(row.units??row.paidOrders)||0;const name=section==='products'?<ProductReference call={call} id={row.id}/>:section==='countries'?(()=>{try{return new Intl.DisplayNames([locale],{type:'region'}).of(row.country)||t('reporting.unknown')}catch{return t('reporting.unknown')}})():taxonomy[section]?.[row.id]||(!isTechnical(row.name)&&row.name)||t('reference.unavailable');return <li key={(row.id??row.country??'-')+row.currency}><span className="reporting-rank">{index+1}</span><div className="reporting-rank-content"><div><strong>{name}</strong><small>{row.currency}</small></div><meter min={0} max={maxima.get(row.currency)} value={Math.max(0,count)} aria-label={t('enterprise.units')}/></div><strong className="reporting-rank-count">{new Intl.NumberFormat(locale).format(count)}</strong></li>})}</ol>}</article>})}
            </div>
        </section>;
    }

    return <div className="reporting">
        <h1>{t('reporting.title')}</h1>
        {archive && <button type="button" disabled={downloading} onClick={() => download(base + '/archive/' + encodeURIComponent(archive), archive)}>{t('reporting.downloadArchive')}</button>}
        <form className="card reporting-filters" onSubmit={event => {event.preventDefault(); setRequest({...filters});}}>
            {['from', 'to', 'compareFrom', 'compareTo'].map(name => <label key={name}>{t('reporting.' + name)}<input type="date" name={name} value={filters[name]} onChange={update} required={name === 'from' || name === 'to'} /></label>)}
            <label>{t('reporting.group')}<select name="group" value={filters.group} onChange={update}>{['day', 'month', 'year'].map(value => <option value={value} key={value}>{t('reporting.' + value)}</option>)}</select></label>
            <label>{t('reporting.currency')}<input name="currency" value={filters.currency} onChange={event => setFilters({...filters, currency: event.target.value.toUpperCase()})} maxLength={3} pattern="[A-Z]{3}" placeholder={t('reporting.all')} /></label>
            <button type="submit">{t('reporting.apply')}</button>
        </form>
        {error && <p role="alert">{error}</p>}
        {loading && <p role="status">{t('reporting.loading')}</p>}
        {data && <>
            <div className="reporting-controls">
                <label>{t('reporting.metric')} <select value={metric} onChange={event => setPreferences(previous=>({...previous,metric:event.target.value}))}>{metrics.map(field => <option key={field} value={field}>{t('reporting.' + field)}</option>)}</select></label>
                {['csv', 'xlsx', 'pdf'].map(format => <button key={format} type="button" disabled={downloading} onClick={() => download(base + '/export/' + format + '?' + params, 'reporting.' + format)}>{format.toUpperCase()}</button>)}
            </div>
            <details className="card"><summary>{t('reporting.metric')}</summary><div className="reporting-controls">{metrics.map(field=><label key={field} style={{display:'flex',alignItems:'center',gap:'.4rem'}}><input type="checkbox" checked={columns.includes(field)} disabled={columns.length===1&&columns.includes(field)} onChange={()=>setPreferences(previous=>toggleColumn(previous,field))}/>{t('reporting.'+field)}</label>)}<button type="button" className="secondary" onClick={()=>setPreferences(defaultPreferences())}>{t('Réinitialiser')}</button></div></details>
            {period(data.current, 'reporting.current')}
            {period(data.comparison, 'reporting.comparison')}
        </>}
    </div>;
}
