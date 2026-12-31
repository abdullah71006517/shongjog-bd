<?php
// বাংলা মন্তব্য: সব রুট এখানে আছে, কোন পেজে কোন কাজ হবে তা ঠিক করে। কাজ বদলানো হয়নি, শুধু মন্তব্য যোগ করা হয়েছে।
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
use Shongjog\Core\{Config,View};
use Shongjog\Controllers\{WebController,ApiController};
if(!Config::installed()){ header('Location: install.php'); exit; }
$route='/'.trim((string)($_GET['r']??''),'/'); if($route==='//') $route='/';
$method=$_SERVER['REQUEST_METHOD']??'GET';
$web=new WebController(); $api=new ApiController();
$routes=[
 'GET /'=>fn()=>$web->home(),'GET /command'=>fn()=>$web->command(),'GET /guidance'=>fn()=>$web->guidance(),'GET /credits'=>fn()=>$web->credits(),'GET /lang'=>fn()=>$web->lang(),
 'GET /login'=>fn()=>$web->loginForm(),'POST /login'=>fn()=>$web->login(),'GET /register'=>fn()=>$web->registerForm(),'POST /register'=>fn()=>$web->register(),
 'GET /forgot'=>fn()=>$web->forgotForm(),'POST /forgot'=>fn()=>$web->forgot(),'GET /reset'=>fn()=>$web->resetForm(),'POST /reset'=>fn()=>$web->reset(),
 'POST /logout'=>fn()=>$web->logout(),'POST /mfa/setup'=>fn()=>$web->mfaSetup(),'POST /mfa/confirm'=>fn()=>$web->mfaConfirm(),
 'GET /report'=>fn()=>$web->reportForm(),'POST /report'=>fn()=>$web->report(),'GET /track'=>fn()=>$web->trackForm(),'POST /track'=>fn()=>$web->track(),
 'GET /incidents'=>fn()=>$web->incidents(),'POST /incidents/verify'=>fn()=>$web->verifyIncident(),'GET /evidence'=>fn()=>$web->evidence(),
 'GET /needs'=>fn()=>$web->needs(),'POST /needs'=>fn()=>$web->createNeed(),'POST /needs/approve'=>fn()=>$web->approveNeed(),
 'GET /inventory'=>fn()=>$web->inventory(),'POST /inventory'=>fn()=>$web->createLot(),'POST /offers'=>fn()=>$web->createOffer(),
 'GET /organizations'=>fn()=>$web->organizations(),'POST /organizations'=>fn()=>$web->createOrg(),'POST /organizations/status'=>fn()=>$web->orgStatus(),
 'GET /allocations'=>fn()=>$web->allocations(),'POST /allocations/request'=>fn()=>$web->requestAllocation(),'POST /allocations/approve'=>fn()=>$web->approveAllocation(),
 'POST /allocations/dispatch'=>fn()=>$web->dispatchAllocation(),'POST /allocations/receive'=>fn()=>$web->receiveAllocation(),
 'POST /allocations/verify-receipt'=>fn()=>$web->verifyReceipt(),'POST /allocations/cancel'=>fn()=>$web->cancelAllocation(),
 'GET /tasks'=>fn()=>$web->tasks(),'POST /tasks'=>fn()=>$web->createTask(),'POST /tasks/status'=>fn()=>$web->taskStatus(),
 'GET /feedback'=>fn()=>$web->feedback(),'POST /feedback'=>fn()=>$web->createFeedback(),'POST /feedback/review'=>fn()=>$web->reviewFeedback(),
 'GET /reports'=>fn()=>$web->reports(),'GET /reports/export.csv'=>fn()=>$web->exportCsv(),'GET /audit'=>fn()=>$web->audit(),
 'GET /admin'=>fn()=>$web->admin(),'POST /admin/role'=>fn()=>$web->adminRole(),'POST /admin/item'=>fn()=>$web->createItem(),'POST /admin/user'=>fn()=>$web->adminCreateUser(),'POST /admin/presentation'=>fn()=>$web->adminPresentation(),'POST /events'=>fn()=>$web->createEvent(),
 'GET /notifications'=>fn()=>$web->notifications(),'POST /notifications/read'=>fn()=>$web->readNotification(),
 'GET /api/v1/health'=>fn()=>$api->health(),'GET /api/v1/geography/counts'=>fn()=>$api->geographyCounts(),'GET /api/v1/geography/children'=>fn()=>$api->geographyChildren(),'GET /api/v1/geography/search'=>fn()=>$api->geographySearch(),'GET /api/v1/events'=>fn()=>$api->events(),'GET /api/v1/map-summary'=>fn()=>$api->mapSummary(),
 'GET /api/v1/shortages'=>fn()=>$api->shortages(),'GET /api/v1/ledger'=>fn()=>$api->ledger(),'GET /api/v1/recommendations'=>fn()=>$api->recommendations(),
 'POST /api/v1/incidents'=>fn()=>$api->createIncident(),'POST /api/v1/sync'=>fn()=>$api->sync(),'POST /api/v1/allocations'=>fn()=>$api->createAllocation(),
];
try{
    $key=$method.' '.$route;
    if(!isset($routes[$key])) throw new RuntimeException('Page not found',404);
    $routes[$key]();
}catch(InvalidArgumentException $e){
    if(str_starts_with($route,'/api/')) View::errorJson('VALIDATION',$e->getMessage(),422);
    flash('error',$e->getMessage()); header('Location: '.($_SERVER['HTTP_REFERER']??url('/'))); exit;
}catch(RuntimeException $e){
    $code=$e->getCode(); $status=in_array($code,[401,403,404,419,429],true)?$code:500;
    if(str_starts_with($route,'/api/')) View::errorJson('ERROR',$status===500?'Something went wrong. The error was logged.':$e->getMessage(),$status);
    if($status===500) error_log((string)$e);
    http_response_code($status);
    View::render('simple',['heading'=>$status===404?'Not found':'Something needs attention','bodyHtml'=>'<p>'.e($status===500?'Something went wrong. The error was logged privately.':$e->getMessage()).'</p><p><a class="btn" href="'.url('/').'">Go home</a></p>'],'Error');
}catch(Throwable $e){
    error_log((string)$e); http_response_code(500);
    if(str_starts_with($route,'/api/')) View::errorJson('ERROR','Something went wrong. The error was logged.',500);
    View::render('simple',['heading'=>'Something went wrong','bodyHtml'=>'<p>The error was logged privately. No internal details are shown.</p><p><a class="btn" href="'.url('/').'">Go home</a></p>'],'Error');
}
