<?php
/**
 * Small PDF writer for invoices (A4 or Letter, Helvetica, Times or Courier, JPEG images). No external library.
 *
 * Text uses the PDF standard fonts with Windows-1252 encoding, so Latin scripts print well;
 * other scripts are replaced by close Latin letters or "?".
 *
 * @package BrightAddonsWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * PDF writer.
 */
class BAFW_PDF {

	/**
	 * Page width in points.
	 *
	 * @var float
	 */
	public $w = 595.28;

	/**
	 * Page height in points.
	 *
	 * @var float
	 */
	public $h = 841.89;

	/**
	 * Page contents.
	 *
	 * @var string[]
	 */
	protected $pages = array();

	/**
	 * Images: name => [ data, width, height, colorspace ].
	 *
	 * @var array
	 */
	protected $images = array();

	/**
	 * Helvetica widths for 32..126.
	 *
	 * @var int[]
	 */
	protected static $regular = array( 278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584 );

	/**
	 * Helvetica-Bold widths for 32..126.
	 *
	 * @var int[]
	 */
	protected static $bold = array( 278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584 );

	/**
	 * Times-Roman widths for 32..126.
	 *
	 * @var int[]
	 */
	protected static $times = array( 250, 333, 408, 500, 500, 833, 778, 180, 333, 333, 500, 564, 250, 333, 250, 278, 500, 500, 500, 500, 500, 500, 500, 500, 500, 500, 278, 278, 564, 564, 564, 444, 921, 722, 667, 667, 722, 611, 556, 722, 722, 333, 389, 722, 611, 889, 722, 722, 556, 722, 667, 556, 611, 722, 722, 944, 722, 722, 611, 333, 278, 333, 469, 500, 333, 444, 500, 444, 500, 444, 333, 500, 500, 278, 278, 500, 278, 778, 500, 500, 500, 500, 333, 389, 278, 500, 500, 722, 500, 500, 444, 480, 200, 480, 541 );

	/**
	 * Times-Bold widths for 32..126.
	 *
	 * @var int[]
	 */
	protected static $times_bold = array( 250, 333, 555, 500, 500, 1000, 833, 278, 333, 333, 500, 570, 250, 333, 250, 278, 500, 500, 500, 500, 500, 500, 500, 500, 500, 500, 333, 333, 570, 570, 570, 500, 930, 722, 667, 722, 722, 667, 611, 778, 778, 389, 500, 778, 667, 944, 722, 778, 611, 778, 722, 556, 667, 722, 722, 1000, 722, 722, 667, 333, 278, 333, 581, 500, 333, 500, 556, 444, 556, 444, 333, 500, 556, 278, 333, 556, 278, 833, 556, 500, 556, 556, 444, 389, 333, 556, 500, 722, 500, 500, 444, 394, 220, 394, 520 );

	/**
	 * Font family: helvetica, times or courier.
	 *
	 * @var string
	 */
	public $font = 'helvetica';

	/**
	 * Set the font family and paper size.
	 *
	 * @param string $font  helvetica, times or courier.
	 * @param string $paper a4 or letter.
	 */
	public function setup( $font = 'helvetica', $paper = 'a4' ) {
		$this->font = in_array( $font, array( 'helvetica', 'times', 'courier' ), true ) ? $font : 'helvetica';
		if ( 'letter' === $paper ) {
			$this->w = 612;
			$this->h = 792;
		}
	}

	/**
	 * Start a new page.
	 */
	public function add_page() {
		$this->pages[] = '';
	}

	/**
	 * Number of pages.
	 *
	 * @return int
	 */
	public function page_count() {
		return count( $this->pages );
	}

	/**
	 * Append to the current page.
	 *
	 * @param string $op Operators.
	 */
	protected function out( $op ) {
		if ( ! $this->pages ) {
			$this->add_page();
		}
		$this->pages[ count( $this->pages ) - 1 ] .= $op . "\n";
	}

	/**
	 * UTF-8 to Windows-1252.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function encode( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
		$text = str_replace( array( "\xC2\xA0", "\xE2\x80\xAF" ), ' ', $text );
		$out  = '';
		if ( function_exists( 'iconv' ) ) {
			$out = @iconv( 'UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- iconv warns on characters it drops.
		}
		if ( false === $out || '' === $out && '' !== $text ) {
			$out = function_exists( 'mb_convert_encoding' ) ? mb_convert_encoding( $text, 'Windows-1252', 'UTF-8' ) : preg_replace( '/[^\x20-\x7E]/', '?', $text );
		}
		return (string) $out;
	}

	/**
	 * Escape for a PDF string.
	 *
	 * @param string $s Windows-1252 text.
	 * @return string
	 */
	protected static function esc( $s ) {
		return str_replace( array( '\\', '(', ')', "\r", "\n" ), array( '\\\\', '\\(', '\\)', '', ' ' ), $s );
	}

	/**
	 * Text width in points.
	 *
	 * @param string $text UTF-8 text.
	 * @param float  $size Font size.
	 * @param bool   $bold Bold.
	 * @return float
	 */
	public function width( $text, $size, $bold = false ) {
		$enc    = self::encode( $text );
		$len    = strlen( $enc );
		if ( 'courier' === $this->font ) {
			return $len * 600 * $size / 1000;
		}
		if ( 'times' === $this->font ) {
			$widths = $bold ? self::$times_bold : self::$times;
			$other  = 500;
		} else {
			$widths = $bold ? self::$bold : self::$regular;
			$other  = 556;
		}
		$total = 0;
		for ( $i = 0; $i < $len; $i++ ) {
			$c      = ord( $enc[ $i ] );
			$total += ( $c >= 32 && $c <= 126 ) ? $widths[ $c - 32 ] : $other;
		}
		return $total * $size / 1000;
	}

	/**
	 * Split text into lines that fit a width.
	 *
	 * @param string $text  Text.
	 * @param float  $size  Size.
	 * @param bool   $bold  Bold.
	 * @param float  $width Width.
	 * @return string[]
	 */
	public function wrap( $text, $size, $bold, $width ) {
		$lines = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $para ) {
			$line = '';
			foreach ( preg_split( '/\s+/', trim( $para ) ) as $word ) {
				$try = '' === $line ? $word : $line . ' ' . $word;
				if ( '' !== $line && $this->width( $try, $size, $bold ) > $width ) {
					$lines[] = $line;
					$line    = $word;
				} else {
					$line = $try;
				}
			}
			$lines[] = $line;
		}
		return $lines;
	}

	/**
	 * Hex color to PDF RGB.
	 *
	 * @param string $hex Color.
	 * @return string
	 */
	protected static function rgb( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			$hex = '000000';
		}
		return sprintf( '%.3F %.3F %.3F', hexdec( substr( $hex, 0, 2 ) ) / 255, hexdec( substr( $hex, 2, 2 ) ) / 255, hexdec( substr( $hex, 4, 2 ) ) / 255 );
	}

	/**
	 * Write text. Y is measured from the top of the page (baseline).
	 *
	 * @param float  $x     X.
	 * @param float  $y     Y.
	 * @param string $text  Text.
	 * @param float  $size  Size.
	 * @param bool   $bold  Bold.
	 * @param string $color Color.
	 * @param string $align left, right or center.
	 */
	public function text( $x, $y, $text, $size = 10, $bold = false, $color = '#14122b', $align = 'left' ) {
		if ( 'right' === $align ) {
			$x -= $this->width( $text, $size, $bold );
		} elseif ( 'center' === $align ) {
			$x -= $this->width( $text, $size, $bold ) / 2;
		}
		$this->out( sprintf( 'BT /%s %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET', $bold ? 'F2' : 'F1', $size, self::rgb( $color ), $x, $this->h - $y, self::esc( self::encode( $text ) ) ) );
	}

	/**
	 * Line.
	 *
	 * @param float  $x1    X1.
	 * @param float  $y1    Y1.
	 * @param float  $x2    X2.
	 * @param float  $y2    Y2.
	 * @param string $color Color.
	 * @param float  $width Width.
	 */
	public function line( $x1, $y1, $x2, $y2, $color = '#dddddd', $width = 0.7 ) {
		$this->out( sprintf( '%.2F w %s RG %.2F %.2F m %.2F %.2F l S', $width, self::rgb( $color ), $x1, $this->h - $y1, $x2, $this->h - $y2 ) );
	}

	/**
	 * Filled rectangle. Y is the top edge.
	 *
	 * @param float  $x     X.
	 * @param float  $y     Y.
	 * @param float  $w     Width.
	 * @param float  $h     Height.
	 * @param string $color Color.
	 */
	public function rect( $x, $y, $w, $h, $color = '#f3f1ff' ) {
		$this->out( sprintf( '%s rg %.2F %.2F %.2F %.2F re f', self::rgb( $color ), $x, $this->h - $y - $h, $w, $h ) );
	}

	/**
	 * JPEG image. Y is the top edge. Height 0 keeps the aspect ratio.
	 *
	 * @param string $file Path to a .jpg file.
	 * @param float  $x    X.
	 * @param float  $y    Y.
	 * @param float  $w    Width.
	 * @param float  $h    Height.
	 * @return float Height used, 0 when the image could not be read.
	 */
	public function jpeg( $file, $x, $y, $w, $h = 0 ) {
		$info = is_readable( $file ) ? getimagesize( $file ) : false;
		if ( ! $info || IMAGETYPE_JPEG !== $info[2] ) {
			return 0;
		}
		$name = '';
		foreach ( $this->images as $key => $img ) {
			if ( isset( $img['file'] ) && $img['file'] === $file ) {
				$name = $key;
			}
		}
		if ( '' === $name ) {
			$name = 'I' . ( count( $this->images ) + 1 );
			$cs   = ( isset( $info['channels'] ) && 4 === (int) $info['channels'] ) ? 'DeviceCMYK' : ( ( isset( $info['channels'] ) && 1 === (int) $info['channels'] ) ? 'DeviceGray' : 'DeviceRGB' );
			$this->images[ $name ] = array(
				'file' => $file,
				'data' => file_get_contents( $file ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file from the media library.
				'w'    => $info[0],
				'h'    => $info[1],
				'cs'   => $cs,
			);
		}
		if ( ! $h ) {
			$h = $w * $info[1] / max( 1, $info[0] );
		}
		$this->out( sprintf( 'q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q', $w, $h, $x, $this->h - $y - $h, $name ) );
		return $h;
	}

	/**
	 * JPEG that covers an area (cropped by the page edge, keeps its aspect ratio).
	 *
	 * @param string $file Path.
	 * @param float  $x    X.
	 * @param float  $y    Y.
	 * @param float  $w    Width.
	 * @param float  $h    Height.
	 */
	public function jpeg_cover( $file, $x, $y, $w, $h ) {
		$info = is_readable( $file ) ? getimagesize( $file ) : false;
		if ( ! $info || IMAGETYPE_JPEG !== $info[2] ) {
			return;
		}
		$ratio = max( $w / max( 1, $info[0] ), $h / max( 1, $info[1] ) );
		$iw    = $info[0] * $ratio;
		$ih    = $info[1] * $ratio;
		$this->out( sprintf( 'q %.2F %.2F %.2F %.2F re W n', $x, $this->h - $y - $h, $w, $h ) );
		$this->jpeg( $file, $x + ( $w - $iw ) / 2, $y + ( $h - $ih ) / 2, $iw, $ih );
		$this->out( 'Q' );
	}

	/**
	 * Build the file.
	 *
	 * @return string
	 */
	public function output() {
		if ( ! $this->pages ) {
			$this->add_page();
		}
		$objects = array();
		$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
		$names      = array(
			'helvetica' => array( 'Helvetica', 'Helvetica-Bold' ),
			'times'     => array( 'Times-Roman', 'Times-Bold' ),
			'courier'   => array( 'Courier', 'Courier-Bold' ),
		);
		$pair       = isset( $names[ $this->font ] ) ? $names[ $this->font ] : $names['helvetica'];
		$objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /' . $pair[0] . ' /Encoding /WinAnsiEncoding >>';
		$objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /' . $pair[1] . ' /Encoding /WinAnsiEncoding >>';
		$next       = 5;
		$xobjects   = '';
		foreach ( $this->images as $name => $img ) {
			$objects[ $next ] = array( '<< /Type /XObject /Subtype /Image /Width ' . $img['w'] . ' /Height ' . $img['h'] . ' /ColorSpace /' . $img['cs'] . ' /BitsPerComponent 8 /Filter /DCTDecode' . ( 'DeviceCMYK' === $img['cs'] ? ' /Decode [1 0 1 0 1 0 1 0]' : '' ) . ' /Length ' . strlen( $img['data'] ) . ' >>', $img['data'] );
			$xobjects        .= '/' . $name . ' ' . $next . ' 0 R ';
			++$next;
		}
		$resources = '<< /Font << /F1 3 0 R /F2 4 0 R >>' . ( $xobjects ? ' /XObject << ' . $xobjects . '>>' : '' ) . ' >>';
		$kids      = array();
		foreach ( $this->pages as $content ) {
			$stream  = function_exists( 'gzcompress' ) ? gzcompress( $content ) : $content;
			$filter  = function_exists( 'gzcompress' ) ? ' /Filter /FlateDecode' : '';
			$content_id             = $next++;
			$objects[ $content_id ] = array( '<< /Length ' . strlen( $stream ) . $filter . ' >>', $stream );
			$page_id                = $next++;
			$objects[ $page_id ]    = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->w . ' ' . $this->h . '] /Resources ' . $resources . ' /Contents ' . $content_id . ' 0 R >>';
			$kids[]                 = $page_id . ' 0 R';
		}
		$objects[2] = '<< /Type /Pages /Kids [' . implode( ' ', $kids ) . '] /Count ' . count( $kids ) . ' >>';
		ksort( $objects );

		$pdf     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
		$offsets = array();
		$max     = max( array_keys( $objects ) );
		foreach ( $objects as $id => $obj ) {
			$offsets[ $id ] = strlen( $pdf );
			if ( is_array( $obj ) ) {
				$pdf .= $id . " 0 obj\n" . $obj[0] . "\nstream\n" . $obj[1] . "\nendstream\nendobj\n";
			} else {
				$pdf .= $id . " 0 obj\n" . $obj . "\nendobj\n";
			}
		}
		$xref = strlen( $pdf );
		$pdf .= "xref\n0 " . ( $max + 1 ) . "\n0000000000 65535 f \n";
		for ( $i = 1; $i <= $max; $i++ ) {
			$pdf .= isset( $offsets[ $i ] ) ? sprintf( "%010d 00000 n \n", $offsets[ $i ] ) : "0000000000 65535 f \n";
		}
		$pdf .= "trailer\n<< /Size " . ( $max + 1 ) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
		return $pdf;
	}
}
