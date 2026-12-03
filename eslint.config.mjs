import firebaseRulesPlugin from '@firebase/eslint-plugin-security-rules';

export default [
  {
    ignores: ['dist/**/*', 'dev-dist/**/*', 'node_modules/**/*', 'laravel/**/*', 'workspace/**/*']
  },
  firebaseRulesPlugin.configs['flat/recommended']
];
