import React from 'react';
import {useLocation} from 'react-router-dom';
import {T} from '../locale';
import {Button} from '../ui';
import {Feedback} from './Feedback';
export class ErrorBoundary extends React.Component {
 state={failed:false};
 static getDerivedStateFromError(){return {failed:true}}
 componentDidUpdate(previous){if(this.state.failed&&previous.resetKey!==this.props.resetKey)this.setState({failed:false})}
 render(){return this.state.failed?<Feedback title="Cette page est indisponible" description="Rechargez la page pour réessayer." onRetry={()=>this.setState({failed:false})}><Button variant="ghost" onClick={()=>window.location.reload()}><T>{"Recharger"}</T></Button></Feedback>:this.props.children}
}
export function RouteErrorBoundary({children}){
 const {pathname,search}=useLocation();
 return <ErrorBoundary resetKey={pathname+search}>{children}</ErrorBoundary>;
}
