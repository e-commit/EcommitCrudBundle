const Encore = require('@symfony/webpack-encore').default; // ES module since Encore 7

Encore.configureRuntimeEnvironment('dev');

const encoreConfig = require('./webpack-encore-config');

async function createWebpackConfig() {
    const webpackConfig = await encoreConfig('tests/Functional/App/var/karma/build').getWebpackConfig();

    delete webpackConfig.entry;
    delete webpackConfig.optimization.runtimeChunk;
    delete webpackConfig.optimization.splitChunks;

    // Replace the mini-css-extract-plugin's loader by the style-loader
    const styleExtensions = ['/\\.css$/', '/\\.s[ac]ss$/', '/\\.less$/', '/\\.styl$/'];
    for (const rule of webpackConfig.module.rules) {
        if (rule.test && rule.oneOf && styleExtensions.includes(rule.test.toString())) {
            rule.oneOf.forEach((oneOf) => {
                oneOf.use[0] = 'style-loader';
            })
        }
    }

    return webpackConfig;
}

// Karma options
module.exports = async function(config) {
    config.set({
        frameworks: ['jasmine-ajax', 'jasmine', 'webpack'],
        browserConsoleLogOptions: {
            level: 'log',
            terminal: false //Remove console.* logs
        },
        files: [
            'tests/assets/js/main.js'
        ],
        preprocessors: {
            'tests/assets/js/main.js': ['webpack']
        },
        webpackMiddleware: {
            stats: 'errors-only',
            noInfo: true,
        },
        browsers: ['Firefox'],
        reporters: ['spec'],
        specReporter: {
            suppressPassed: true,
        },
        webpack: await createWebpackConfig()
    });
};
