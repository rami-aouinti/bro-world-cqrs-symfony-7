import {T} from '../locale';
import React from 'react';
import {Button} from '../ui';
export class ErrorBoundary extends React.Component {
 state={failed:false};
 static getDerivedStateFromError(){return {failed:true}}
 render(){return this.state.failed?<section className="ui-card" role="alert"><h2><T>{"Cette page est indisponible"}</T></h2><p><T>{"Rechargez la page pour réessayer."}</T></p><Button onClick={()=>window.location.reload()}><T>{"Recharger"}</T></Button></section>:this.props.children}
}
