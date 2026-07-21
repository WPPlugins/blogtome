<?php

namespace Blgt\Vendor\Mpdf\Container;

interface ContainerInterface
{

	public function get($id);

	public function has($id);

}
