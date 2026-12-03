import {QueryClient} from '@tanstack/react-query';
export function createResourceClient(){
 return new QueryClient({defaultOptions:{queries:{retry:false,staleTime:0,gcTime:0,refetchOnWindowFocus:false,refetchOnReconnect:false}}});
}
export const resourceClient=createResourceClient();
