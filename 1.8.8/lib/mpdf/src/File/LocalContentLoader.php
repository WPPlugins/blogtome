<?php

namespace Blgt\Vendor\Mpdf\File;

class LocalContentLoader implements \Blgt\Vendor\Mpdf\File\LocalContentLoaderInterface
{

	public function load($path)
	{
		return file_get_contents($path);
	}

}
