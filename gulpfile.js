//= ::::::::::::: DECLARATIONS::::::::::::::::::: =//

const gulp = require('gulp');

//= STYLES ==========================================
const nodeSass = require('sass');
const gulpSass = require('gulp-sass');
const sass = gulpSass(nodeSass);
const autoPrefixer = require('gulp-autoprefixer');

//= JAVASCRIPT ======================================
const webpack = require('webpack-stream');

//= HTML ============================================
const include = require('gulp-file-include');
const sync = require('browser-sync').init({
	proxy: 'https://pochta-rts.local'
});


//= ::::::::::::::::::: TASKS :::::::::::::::::::: =//
//= Styles ===========================================
gulp.task('scss', () => {
	return gulp.src('./src/scss/**/*.scss')
		.pipe(sass({
			includePaths: ['node_modules'],
			silenceDeprecations: ['legacy-js-api', 'import', 'global-builtin', 'color-functions', 'slash-div' ]
		}))
		.pipe(autoPrefixer())
		.pipe(gulp.dest('./release/templates/pochtarts/resource/css/'))
		.pipe(sync.stream());
})

//= HTML =============================================
gulp.task('html', () => {
	return gulp.src('./src/html/**/*.html')
		.pipe(include())
		.pipe(gulp.dest('./release/!static/'))
		.pipe(sync.stream())
})

//= JAVASCRIPT =======================================
gulp.task('java', () => {
	return gulp.src('./src/ts/master.ts')
		.pipe(webpack(require('./webpack.config.js')))
		.pipe(gulp.dest('./release/templates/pochtarts/resource/js/'))
		.pipe(sync.stream())
});

//= WATCH ============================================
gulp.task('watch', () => {
	gulp.watch('./src/scss/**/*.scss', gulp.series('scss'));
	gulp.watch('./src/html/**/*.html', gulp.series('html'));
	gulp.watch('./src/ts/**/*.*', gulp.series('java'));
})