<?
//Env
$env_name = "__ENV__";

$is_dev = preg_match("/-dev|wdev/i",$_SERVER["SERVER_NAME"]);
$is_pre = preg_match("/-pre|wsimul/i",$_SERVER["SERVER_NAME"]);
$is_prod = !$is_dev && !$is_pre;

$is_test = preg_match("/test/i",$env_name);

$env_css_class=($is_pre ? 'preprod' : '').($is_dev ? 'dev' : '');

//Type
$env_type = "__EnvType__"; //ne pas changer en Dev
if($is_dev && preg_match("/extranet|sigare/i",$_SERVER["SCRIPT_FILENAME"])) $env_type = "extranet";
if($is_dev && preg_match("/intranet/i",$_SERVER["SCRIPT_FILENAME"])) $env_type = "intranet";

$is_intranet = $env_type == "intranet";
$is_extranet = !$is_intranet;

//Recaptcha

$recaptcha_sitekey = "__RecaptchaSiteKey__";
$recaptcha_secretkey = "__RecaptchaSecretKey__";

$compte_ad_user = "__Sigare.user__";
$compte_ad_password = "__Sigare.pwd__";

if($is_dev)
{
	$recaptcha_sitekey = "6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI";
	$recaptcha_secretkey = "6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe";

	$compte_ad_user = "devsigare";
	$compte_ad_password = "pUAt9fc5mQrln!";
}

?>