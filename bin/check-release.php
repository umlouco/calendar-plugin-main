<?php
use function LicinioEventCalendar\get_event_posts;
use LicinioEventCalendar\{BlockRenderer, EditorPreview};
if (!defined('WP_CLI') || !WP_CLI) { exit; }
global $failed, $ids;
$failed = 0;
function verify($ok, $label) { global $failed; echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n"; if (!$ok) $failed++; }
$ids=[];
function fixture($name,$start,$end='', $extra=[]) { global $ids; $id=wp_insert_post(array_merge(['post_type'=>'licinio_event','post_status'=>'publish','post_title'=>$name],$extra)); $ids[]=$id; update_post_meta($id,'_licinio_event_start_date',$start); if($end!=='') update_post_meta($id,'_licinio_event_end_date',$end); return $id; }
$now=time();
$active=fixture('Release QA upcoming',$now+86400);
$expired=fixture('Release QA expired',$now-864000);
$span=fixture('Release QA spanning',$now-86400,$now+8640000);
$protected=fixture('Release QA protected',$now+86400,'',['post_password'=>'secret']);
$draft=fixture('Release QA draft',$now+86400,'',['post_status'=>'draft']);
$native=fixture('Release QA native',wp_date('Y-m-d',$now+172800));
try {
 $found=array_column(get_event_posts('','','week','',''),'ID');
 verify(in_array($active,$found)&&in_array($span,$found)&&in_array($native,$found),'shared query includes upcoming, native date and spanning events');
 verify(!in_array($expired,$found)&&!in_array($protected,$found)&&!in_array($draft,$found),'shared query excludes expired, protected and draft events');
 foreach ([['start'=>gmdate('c',$now),'end'=>gmdate('c',$now+604800)],['start'=>gmdate('c',$now)],['end'=>gmdate('c',$now+604800)]] as $params) {
  $req=new WP_REST_Request('GET','/licinio-event-calendar/v1/events'); foreach($params as $k=>$v)$req->set_param($k,$v);
  $res=rest_do_request($req);$found=array_column($res->get_data(),'id');
  verify($res->get_status()===200&&in_array($span,$found)&&in_array($active,$found),'REST range '.implode(',',array_keys($params)));
  verify(!in_array($protected,$found)&&!in_array($draft,$found),'REST privacy exclusions');
  foreach ($res->get_data() as $event) { if ($event['id'] === $active) verify($event['start'] === wp_date('Y-m-d\\TH:i:sP', $now+86400, new DateTimeZone(LicinioEventCalendar\get_calendar_timezone())), 'REST uses configured calendar timezone'); }
 }
 foreach([$protected,$draft] as $id)verify(rest_do_request(new WP_REST_Request('GET','/licinio-event-calendar/v1/events/'.$id))->get_status()===404,'single REST denies protected/draft');
 $html=(new BlockRenderer(new EditorPreview()))->event_list(['period'=>'month']);
 verify(str_contains($html,'Release QA upcoming')&&str_contains($html,'Release QA spanning')&&!str_contains($html,'Release QA expired')&&!str_contains($html,'Release QA protected'),'list event selection');
 foreach(['calendar','event-list','event-category-view','event-timeline'] as $block) {
  $b=WP_Block_Type_Registry::get_instance()->get_registered('licinio/'.$block);
  verify($b&&is_callable($b->render_callback)&&strlen(render_block(['blockName'=>'licinio/'.$block,'attrs'=>['period'=>'month'],'innerBlocks'=>[],'innerHTML'=>'','innerContent'=>[]]))>50,'dynamic block '.$block);
 }
 foreach(['calendar','event_list','category_view','timeline'] as $tag) {
  $html=do_shortcode('[licinio_'.$tag.' period="month"]'); verify(strlen($html)>50&&!str_contains($html,'[licinio_'),'shortcode '.$tag);
 }
 foreach(['calendar','event-list','category-view','timeline'] as $type)verify(str_contains((new EditorPreview())->render($type,['period'=>'month']),'Release QA upcoming'),'real editor preview '.$type);
 update_post_meta($active,'_licinio_event_max_attendees',1);update_post_meta($active,'_licinio_event_cf7_form_id',123);
 $_POST['_licinio_event_id']=$active;
 $form=new class {function id(){return 123;}};
 LicinioEventCalendar\CF7Integration::handle_submission($form);
 verify(LicinioEventCalendar\is_event_full($active),'successful submission updates capacity');
 LicinioEventCalendar\CF7Integration::handle_submission($form);
 verify((int)get_post_meta($active,'_licinio_event_booked_count',true)===1,'sequential submissions do not exceed capacity');
 unset($_POST['_licinio_event_id']);
} finally {foreach($ids as $id)wp_delete_post($id,true);}
if($failed)WP_CLI::error("$failed failed checks");
