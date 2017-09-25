<?php
/**
 * Created by PhpStorm.
 * User: Powerless
 * Date: 17/5/4
 * Time: 14:05
 */

/**
 * 微信支付API异常类
 *
 * Class WxPayException
 * @package wxpay
 */
class WxPayException extends Yaf_Exception
{
    public function errorMessage()
    {
        return $this->getMessage();
    }
}