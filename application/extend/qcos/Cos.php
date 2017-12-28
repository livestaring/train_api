<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 17/12/28
 * Time: 10:04
 */

Yaf_Loader::import(EXTEND_PATH.'/qcos/Api.php');

class Cos
{
    public function index()
    {

        date_default_timezone_set('PRC');
//bucketname
        $bucket = 'livetrain';
//uploadlocalpath
        $src = './hello.txt';
//cospath
        $dst = '/testfolder/hello.txt';
//downloadlocalpath
        $dst2 = 'hello2.txt';
//cosfolderpath
        $folder = '/testfolder';
//config your information
        $config = array(
            'app_id' => '1253124583',
            'secret_id' => 'AKIDtgYUGtVaisvoaU8CVt6tWzIfGl5TMuyr',
            'secret_key' => 'uegcT9f09JNGyX0ITTJzUoMWXcYL0Ubg',
            'region' => 'bj',   // bucket所属地域：华北 'tj' 华东 'sh' 华南 'gz'
            'timeout' => 60
        );
        $cosApi = new Api($config);

// 创建文件夹
        $ret = $cosApi->createFolder($bucket, $folder);
        var_dump($ret);

// 将文件上传到存储桶。
        $ret = $cosApi->upload($bucket, $src, $dst);
        var_dump($ret);

// 下载文件
        $ret = $cosApi->download($bucket, $dst, $dst2);
        var_dump($ret);
        unlink($dst2);

// 列出文件夹。
        $ret = $cosApi->listFolder($bucket, $folder);
        var_dump($ret);

// 更新文件夹信息。
        $bizAttr = "";
        $ret = $cosApi->updateFolder($bucket, $folder, $bizAttr);
        var_dump($ret);

// 更新文件信息。
        $bizAttr = '';
        $authority = 'eWPrivateRPublic';
        $customerHeaders = array(
            'Cache-Control' => 'no',
            'Content-Type' => 'application/pdf',
            'Content-Language' => 'ch',
        );
        $ret = $cosApi->update($bucket, $dst, $bizAttr,$authority, $customerHeaders);
        var_dump($ret);

// 统计文件夹。
        $ret = $cosApi->statFolder($bucket, $folder);
        var_dump($ret);

// 统计文件。
        $ret = $cosApi->stat($bucket, $dst);
        var_dump($ret);

// 复制文件。
        $ret = $cosApi->copyFile($bucket, $dst, $dst . '_copy');
        var_dump($ret);

// 移动文件。
        $ret = $cosApi->moveFile($bucket, $dst, $dst . '_move');
        var_dump($ret);

// 删除文件。
        $ret = $cosApi->delFile($bucket, $dst . '_copy');
        var_dump($ret);
        $ret = $cosApi->delFile($bucket, $dst . '_move');
        var_dump($ret);

// 删除文件夹。
        $ret = $cosApi->delFolder($bucket, $folder);
        var_dump($ret);
    }
}