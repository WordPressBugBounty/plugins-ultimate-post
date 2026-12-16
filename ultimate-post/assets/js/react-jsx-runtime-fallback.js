/**
 * Fallback for the `react-jsx-runtime` script that WordPress registers from 6.6 on.
 *
 * PostX's bundles load the JSX runtime from WordPress (`window.ReactJSXRuntime`) instead of
 * shipping a copy. On WordPress before 6.6 that script doesn't exist, so this file provides the
 * same `jsx`, `jsxs` and `Fragment` exports on top of `window.React`. Registered only when
 * WordPress has no `react-jsx-runtime` script (see Initialization::register_jsx_runtime_fallback()).
 */
( function ( React ) {
	if ( ! React || window.ReactJSXRuntime ) {
		return;
	}
	function jsx( type, props, key ) {
		var config = props;
		if ( key !== undefined ) {
			config = Object.assign( {}, props, { key: key } );
		}
		return React.createElement( type, config );
	}
	window.ReactJSXRuntime = {
		jsx: jsx,
		jsxs: jsx,
		Fragment: React.Fragment,
	};
} )( window.React );
