<?php
/**
 * Created by PhpStorm.
 * User: Administrator
 * Date: 2017-9-22
 * Time: 18:02
 */

class AboutModel
{
    /**
     * 图片上传
     */
    public function uploadAction($file)
    {
        $root = IMG_LIVESTAR.VERSION_LIVESTAR.'/Default/';
        $pathName = $this->pathName();
        $path = $root.$pathName['path'];
        $this->checkPath($path);
        $type = pathinfo($file["name"]);
        $info = move_uploaded_file($file["tmp_name"],$path.$pathName['name'].'.'.$type['extension']);
        if($info){
            $data['path'] = $pathName['path'];
            $data['file'] = $pathName['name'].'.'.$type['extension'];
        }else{
            $data['code'] = 400;
            $data['error'] = '上传错误';
        }
        return $data;
    }

    public function pathName()
    {
        $data['path'] = date('Y/m/');
        $data['name'] = dechex(microtime (true)*10000);
        return $data;
    }

    public function moveImg($path,$file,$type)
    {
        $root = IMG_LIVESTAR.VERSION_LIVESTAR;
        $original = $root.'/Default/'.$path.$file;
        switch ($type){
            case 1:
                $address = $root.'/User/'.$path;
                $filePath = HTTP_WEB.VERSION_LIVESTAR.'/User/'.$path.$file;
                break;
            case 2:
                $address = $root.'/Society/'.$path;
                $filePath = HTTP_WEB.VERSION_LIVESTAR.'/Society/'.$path.$file;
                break;
            case 3:
                $address = $root.'/Live/'.$path;
                $filePath = HTTP_WEB.VERSION_LIVESTAR.'/Live/'.$path.$file;
                break;
            default:
                $address = $root.'/Default/'.$path;
                $filePath = HTTP_WEB.VERSION_LIVESTAR.'/Default/'.$path.$file;
                break;
        }
        $this->checkPath($address);
        $new = $address.$file;
        rename($original, $new);
        return $filePath;
    }

    public function deleteImg($pathFile)
    {
        $root = IMG_LIVESTAR.$pathFile;
        @unlink($root);
    }

    protected function checkPath($path)
    {
        if (is_dir($path)) {
            return true;
        }
        if (mkdir($path, 0755, true)) {
            return true;
        } else {
            $error = "目录 {$path} 创建失败！";
            return false;
        }
    }

    /**
     * 版本控制
     */
    public function versionAction($type)
    {
        $data = Db::name('version')
            ->field('description,number,digital,forcibly,link,updatetime,createtime')
            ->where('type',$type)
            ->order('id desc')
            ->find();
        return $data;
    }

    public function area()
    {
        $data = Db::name('region')
            ->field('code,name,parent_id,shortname,level')
            ->where('status',1)
            ->select();
        return $data;
    }
}