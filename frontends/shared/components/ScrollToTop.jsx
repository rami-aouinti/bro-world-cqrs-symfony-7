import {useLayoutEffect} from 'react';
import {useLocation} from 'react-router-dom';
import {resetPageScroll} from '../scroll-reset.js';

export function ScrollToTop(){
  const {pathname}=useLocation();
  useLayoutEffect(()=>{
    const previous=window.history.scrollRestoration;
    window.history.scrollRestoration='manual';
    return ()=>{window.history.scrollRestoration=previous;};
  },[]);
  useLayoutEffect(()=>{resetPageScroll(window,document);},[pathname]);
  return null;
}
