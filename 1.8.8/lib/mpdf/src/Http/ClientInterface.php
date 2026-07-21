<?php

namespace Blgt\Vendor\Mpdf\Http;

use Blgt\Vendor\Psr\Http\Message\RequestInterface;

interface ClientInterface
{

	public function sendRequest(RequestInterface $request);

}
