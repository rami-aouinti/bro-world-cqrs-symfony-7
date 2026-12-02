export default {stories:['../stories/**/*.stories.jsx'],framework:{name:'@storybook/react-vite',options:{}},addons:[],viteFinal:async config=>({...config,root:process.cwd()})};
