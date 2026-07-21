<?php

namespace Blgt\Vendor\Mpdf\Tag;

use Blgt\Vendor\Mpdf\Strict;

use Blgt\Vendor\Mpdf\Cache;
use Blgt\Vendor\Mpdf\Color\ColorConverter;
use Blgt\Vendor\Mpdf\CssManager;
use Blgt\Vendor\Mpdf\Form;
use Blgt\Vendor\Mpdf\Image\ImageProcessor;
use Blgt\Vendor\Mpdf\Language\LanguageToFontInterface;
use Blgt\Vendor\Mpdf\Mpdf;
use Blgt\Vendor\Mpdf\Otl;
use Blgt\Vendor\Mpdf\SizeConverter;
use Blgt\Vendor\Mpdf\TableOfContents;

abstract class Tag
{

	use Strict;

	/**
	 * @var \Blgt\Vendor\Mpdf\Mpdf
	 */
	protected $mpdf;

	/**
	 * @var \Blgt\Vendor\Mpdf\Cache
	 */
	protected $cache;

	/**
	 * @var \Blgt\Vendor\Mpdf\CssManager
	 */
	protected $cssManager;

	/**
	 * @var \Blgt\Vendor\Mpdf\Form
	 */
	protected $form;

	/**
	 * @var \Blgt\Vendor\Mpdf\Otl
	 */
	protected $otl;

	/**
	 * @var \Blgt\Vendor\Mpdf\TableOfContents
	 */
	protected $tableOfContents;

	/**
	 * @var \Blgt\Vendor\Mpdf\SizeConverter
	 */
	protected $sizeConverter;

	/**
	 * @var \Blgt\Vendor\Mpdf\Color\ColorConverter
	 */
	protected $colorConverter;

	/**
	 * @var \Blgt\Vendor\Mpdf\Image\ImageProcessor
	 */
	protected $imageProcessor;

	/**
	 * @var \Blgt\Vendor\Mpdf\Language\LanguageToFontInterface
	 */
	protected $languageToFont;

	const ALIGN = [
		'left' => 'L',
		'center' => 'C',
		'right' => 'R',
		'top' => 'T',
		'text-top' => 'TT',
		'middle' => 'M',
		'baseline' => 'BS',
		'bottom' => 'B',
		'text-bottom' => 'TB',
		'justify' => 'J'
	];

	public function __construct(
		Mpdf $mpdf,
		Cache $cache,
		CssManager $cssManager,
		Form $form,
		Otl $otl,
		TableOfContents $tableOfContents,
		SizeConverter $sizeConverter,
		ColorConverter $colorConverter,
		ImageProcessor $imageProcessor,
		LanguageToFontInterface $languageToFont
	) {

		$this->mpdf = $mpdf;
		$this->cache = $cache;
		$this->cssManager = $cssManager;
		$this->form = $form;
		$this->otl = $otl;
		$this->tableOfContents = $tableOfContents;
		$this->sizeConverter = $sizeConverter;
		$this->colorConverter = $colorConverter;
		$this->imageProcessor = $imageProcessor;
		$this->languageToFont = $languageToFont;
	}

	public function getTagName()
	{
		$tag = get_class($this);
		return strtoupper(str_replace('Blgt\Vendor\Mpdf\Tag\\', '', $tag));
	}

	protected function getAlign($property)
	{
		$property = strtolower($property);
		return array_key_exists($property, self::ALIGN) ? self::ALIGN[$property] : '';
	}

	abstract public function open($attr, &$ahtml, &$ihtml);

	abstract public function close(&$ahtml, &$ihtml);

}
