/*
 * Henge Linkcard: branded QR codes.
 * Needs qr.js (qrcode-generator). Exposes window.LBBCQR.
 *
 *   LBBCQR.svg( text, opts )  -> Promise<string>  (self-contained SVG markup)
 *   LBBCQR.png( text, opts, px ) -> Promise<string> (data URL)
 *
 * opts: { fg:'#111', bg:'#fff', dots:'square'|'rounded'|'dots', logo:'url', logoShape:'square'|'circle' }
 */
( function () {
	'use strict';

	function esc( s ) {
		return String( s ).replace( /[&<>"]/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ c ];
		} );
	}

	function toDataUrl( url ) {
		return new Promise( function ( resolve ) {
			if ( ! url ) {
				resolve( '' );
				return;
			}
			if ( 0 === url.indexOf( 'data:' ) ) {
				resolve( url );
				return;
			}
			var img = new Image();
			img.crossOrigin = 'anonymous';
			img.onload = function () {
				try {
					var c = document.createElement( 'canvas' );
					var max = 256;
					var r = Math.min( 1, max / Math.max( img.naturalWidth, img.naturalHeight ) );
					c.width = Math.max( 1, Math.round( img.naturalWidth * r ) );
					c.height = Math.max( 1, Math.round( img.naturalHeight * r ) );
					c.getContext( '2d' ).drawImage( img, 0, 0, c.width, c.height );
					resolve( c.toDataURL( 'image/png' ) );
				} catch ( e ) {
					resolve( '' );
				}
			};
			img.onerror = function () {
				resolve( '' );
			};
			img.src = url;
		} );
	}

	function natural( dataUrl ) {
		return new Promise( function ( resolve ) {
			var i = new Image();
			i.onload = function () {
				resolve( { w: i.naturalWidth || 1, h: i.naturalHeight || 1 } );
			};
			i.onerror = function () {
				resolve( { w: 1, h: 1 } );
			};
			i.src = dataUrl;
		} );
	}

	function build( text, o, logoData, logoDims ) {
		var hasLogo = !! logoData;
		var q = window.qrcode( 0, hasLogo ? 'H' : 'M' );
		q.addData( text );
		q.make();
		var n = q.getModuleCount();
		var quiet = 3;
		var size = n + quiet * 2;
		var fg = o.fg || '#111111';
		var bg = o.bg || '#ffffff';
		var style = o.dots || 'square';

		// Logo box, in modules. Keep it under ~20% of the width so scanners cope.
		var box = hasLogo ? Math.round( n * 0.2 ) : 0;
		if ( box % 2 !== n % 2 ) {
			box += 1;
		}
		var pad = 1;
		var lo = ( size - box ) / 2;
		var clearFrom = lo - pad;
		var clearTo = lo + box + pad;

		function inLogo( r, c ) {
			if ( ! hasLogo ) {
				return false;
			}
			var x = c + quiet;
			var y = r + quiet;
			return x + 1 > clearFrom && x < clearTo && y + 1 > clearFrom && y < clearTo;
		}
		function inFinder( r, c ) {
			return ( r < 7 && c < 7 ) || ( r < 7 && c >= n - 7 ) || ( r >= n - 7 && c < 7 );
		}

		var d = '';
		var circles = '';
		for ( var r = 0; r < n; r++ ) {
			for ( var c = 0; c < n; c++ ) {
				if ( ! q.isDark( r, c ) || inLogo( r, c ) ) {
					continue;
				}
				var x = c + quiet;
				var y = r + quiet;
				if ( inFinder( r, c ) && style !== 'square' ) {
					continue; // drawn separately
				}
				if ( style === 'dots' ) {
					circles += '<circle cx="' + ( x + 0.5 ) + '" cy="' + ( y + 0.5 ) + '" r="0.46"/>';
				} else {
					d += 'M' + x + ' ' + y + 'h1v1h-1z';
				}
			}
		}

		var finders = '';
		if ( style !== 'square' ) {
			var rad = style === 'dots' ? 2.4 : 1.6;
			[ [ 0, 0 ], [ n - 7, 0 ], [ 0, n - 7 ] ].forEach( function ( p ) {
				var fx = p[ 0 ] + quiet;
				var fy = p[ 1 ] + quiet;
				finders += '<rect x="' + fx + '" y="' + fy + '" width="7" height="7" rx="' + rad + '" fill="' + esc( fg ) + '"/>';
				finders += '<rect x="' + ( fx + 1 ) + '" y="' + ( fy + 1 ) + '" width="5" height="5" rx="' + ( rad * 0.7 ) + '" fill="' + esc( bg ) + '"/>';
				finders += '<rect x="' + ( fx + 2 ) + '" y="' + ( fy + 2 ) + '" width="3" height="3" rx="' + ( rad * 0.45 ) + '" fill="' + esc( fg ) + '"/>';
			} );
		}

		var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" shape-rendering="geometricPrecision" role="img" aria-label="QR code">';
		svg += '<rect width="' + size + '" height="' + size + '" fill="' + esc( bg ) + '"/>';
		if ( style === 'rounded' ) {
			// Soft look: rounded finders plus a light rounded stroke on each module.
			svg += '<path fill="' + esc( fg ) + '" stroke="' + esc( fg ) + '" stroke-width="0.18" stroke-linejoin="round" d="' + d + '"/>';
		} else if ( style === 'dots' ) {
			svg += '<g fill="' + esc( fg ) + '">' + circles + '</g>';
		} else {
			svg += '<path fill="' + esc( fg ) + '" d="' + d + '"/>';
		}
		svg += finders;

		if ( hasLogo ) {
			var circle = o.logoShape === 'circle';
			var cx = size / 2;
			var cy = size / 2;
			var padBox = box + 0.8;
			svg += circle ?
				'<circle cx="' + cx + '" cy="' + cy + '" r="' + ( padBox / 2 ) + '" fill="' + esc( bg ) + '"/>' :
				'<rect x="' + ( cx - padBox / 2 ) + '" y="' + ( cy - padBox / 2 ) + '" width="' + padBox + '" height="' + padBox + '" rx="1.2" fill="' + esc( bg ) + '"/>';
			var iw = box;
			var ih = box;
			if ( ! circle && logoDims ) {
				var ratio = logoDims.w / logoDims.h;
				if ( ratio > 1 ) {
					ih = box / ratio;
				} else {
					iw = box * ratio;
				}
			}
			var ix = cx - iw / 2;
			var iy = cy - ih / 2;
			if ( circle ) {
				svg += '<clipPath id="hlbqr-c"><circle cx="' + cx + '" cy="' + cy + '" r="' + ( box / 2 ) + '"/></clipPath>';
				svg += '<image x="' + ( cx - box / 2 ) + '" y="' + ( cy - box / 2 ) + '" width="' + box + '" height="' + box + '" preserveAspectRatio="xMidYMid slice" clip-path="url(#hlbqr-c)" href="' + logoData + '"/>';
			} else {
				svg += '<image x="' + ix + '" y="' + iy + '" width="' + iw + '" height="' + ih + '" preserveAspectRatio="xMidYMid meet" href="' + logoData + '"/>';
			}
		}
		return svg + '</svg>';
	}

	function svg( text, opts ) {
		opts = opts || {};
		if ( typeof window.qrcode !== 'function' ) {
			return Promise.reject( new Error( 'QR library missing' ) );
		}
		return toDataUrl( opts.logo ).then( function ( data ) {
			if ( ! data ) {
				return build( text, opts, '', null );
			}
			return natural( data ).then( function ( dims ) {
				return build( text, opts, data, dims );
			} );
		} );
	}

	function png( text, opts, px ) {
		px = px || 1200;
		return svg( text, opts ).then( function ( markup ) {
			return new Promise( function ( resolve, reject ) {
				var img = new Image();
				img.onload = function () {
					var c = document.createElement( 'canvas' );
					c.width = px;
					c.height = px;
					var ctx = c.getContext( '2d' );
					ctx.imageSmoothingEnabled = false;
					ctx.drawImage( img, 0, 0, px, px );
					resolve( c.toDataURL( 'image/png' ) );
				};
				img.onerror = function () {
					reject( new Error( 'Could not draw the QR code' ) );
				};
				img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( markup );
			} );
		} );
	}

	window.LBBCQR = { svg: svg, png: png };
}() );
