<?php

namespace PhalconApi\Http;

use Phalcon\Http\ResponseInterface;
use PhalconApi\Constants\Services;
use PhalconApi\Exception;

class Response extends \Phalcon\Http\Response
{
    public function setErrorContent(\Exception $e, $developerInfo = false)
    {
        $di = $this->getDI();
        /** @var \PhalconApi\Helpers\ErrorHelper|null $errorHelper */
        $errorHelper = $di->has(Services::ERROR_HELPER) ? $di->get(Services::ERROR_HELPER) : null;

        $errorCode = $e->getCode();
        $definition = $errorHelper?->get($errorCode);
        $statusCode = $definition['statusCode'] ?? 500;

        $error = [
            'code' => $errorCode,
            'message' => $definition['message'] ?? 'Internal server error',
        ];

        if ($e instanceof Exception && $e->getUserInfo() != null) {
            $error['info'] = $e->getUserInfo();
        }

        if ($developerInfo === true) {

            /** @var Request $request */
            $request = $di->get(Services::REQUEST);
            $developerResponse = [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'request' => $request->getMethod() . ' ' . $request->getURI()
            ];

            if ($e instanceof Exception && $e->getDeveloperInfo() != null) {
                $developerResponse['info'] = $e->getDeveloperInfo();
            }

            $error['developer'] = $developerResponse;
        }

        $this->setJsonContent(['error' => $error]);
        $this->setStatusCode($statusCode);
    }

    public function setJsonContent($content, int $jsonOptions = 0, int $depth = 512): ResponseInterface
    {
        $result = parent::setJsonContent($content, $jsonOptions, $depth);

        $this->setContentType('application/json', 'UTF-8');
        $this->setHeader('E-Tag', md5($this->getContent()));

        return $result;
    }
}
