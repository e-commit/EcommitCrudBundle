module.exports = function (outputPath) {
    var Encore = require('@symfony/webpack-encore').default; // ES module since Encore 7

    if (!Encore.isRuntimeEnvironmentConfigured()) {
        Encore.configureRuntimeEnvironment(process.env.NODE_ENV || 'dev');
    }

    Encore
        .setOutputPath(outputPath)
        .setPublicPath('/build')
        .addEntry('app', './tests/Functional/App/assets/js/app.js')
        .splitEntryChunks()
        .enableSingleRuntimeChunk()
        .cleanupOutputBeforeBuild()
        .enableSourceMaps(!Encore.isProduction())
        .enableVersioning(false)
    ;

    return Encore;
}
