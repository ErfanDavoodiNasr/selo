export const config = window.SELO_CONFIG || {};
export const basePath = (config.basePath || '').replace(/\/$/, '');
