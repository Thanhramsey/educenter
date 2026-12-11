<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\FinanceService;
use DomainException;

class FinanceController extends BaseController
{
    private FinanceService $finance;
    public function __construct() { $this->finance = new FinanceService(); }
    private function actor(): int { return (int) auth()->user()->id; }
    public function history(int $student): string
    {
        $rows=array_values(array_filter($this->finance->receipts(),static fn($r)=>(int)$r['student_id']===$student));
        return view('finance/_history',['receipts'=>$rows]);
    }
    public function report(int $student): string
    {
        $db=db_connect();
        $row=$db->table('students')->where(['id'=>$student,'deleted_at'=>null])->get()->getRowArray();
        if(!$row) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $packages=array_values(array_filter($this->finance->studentLedger(),static fn($p)=>(int)$p['student_id']===$student && $p['package_id']));
        $attendance=$db->query("SELECT a.*,t.session_date,c.name class_name FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id JOIN classes c ON c.id=t.class_id WHERE a.student_id=? AND t.status<>'cancelled' ORDER BY t.session_date,a.id",[$student])->getResultArray();
        $receipts=array_values(array_filter($this->finance->receipts(),static fn($r)=>(int)$r['student_id']===$student));
        $phones=$db->query('SELECT g.phone FROM student_guardians sg JOIN guardians g ON g.id=sg.guardian_id WHERE sg.student_id=? AND sg.revoked_at IS NULL AND g.deleted_at IS NULL',[$student])->getResultArray();
        $data=['student'=>$row,'packages'=>$packages,'attendance'=>$attendance,'receipts'=>$receipts,'phones'=>implode(' · ',array_filter(array_column($phones,'phone'))),'center'=>(new \App\Services\CenterSettingsService())->get()];
        $data['monthly']=(new \App\Services\MonthlyFeeReportService())->summarize($packages,$attendance);
        $selected=$this->request->getGet('package');
        $data['selectedPackage']=is_string($selected)&&ctype_digit($selected)?(int)$selected:0;
        $month=$this->request->getGet('month');
        $data['selectedMonth']=is_string($month)&&preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/',$month)?$month:null;
        $receipt=$this->request->getGet('receipt');
        $data['currentReceipt']=null;
        if(is_string($receipt)&&ctype_digit($receipt)) foreach($receipts as $r) if((int)$r['id']===(int)$receipt) $data['currentReceipt']=$r;
        return view('finance/_report',$data);
    }
    public function index(): string
    {
        $ledger=$this->finance->studentLedger();$error=null;$stats=null;$pager='';$groups=[];$count=0;
        $directory=new \App\Services\FinanceDirectoryService();$filters=$directory->filters($this->request->getGet());
        $tab=$this->request->getGet('tab')==='statistics'?'statistics':'payments';
        if($tab==='statistics') {
            try { $stats=$this->finance->statistics((string)($this->request->getGet('from')??date('Y-01-01')),(string)($this->request->getGet('to')??date('Y-m-d')),$ledger); }
            catch(DomainException $e){$error=$e->getMessage();$stats=$this->finance->statistics(date('Y-01-01'),date('Y-m-d'),$ledger);}
        } else {
            $groups=$directory->groups($ledger,$filters);
            $count=count($groups);$page=max(1,min(max(1,(int)ceil($count/10)),(int)$this->request->getGet('page')));
            $groups=array_slice($groups,($page-1)*10,10);
            $pager=service('pager')->makeLinks($page,10,$count);
        }
        return $this->page('finance/index',['title'=>'Học phí & Công nợ','groups'=>$groups,'count'=>$count,'filters'=>$filters,'stats'=>$stats,'statsError'=>$error,'tab'=>$tab,'pager'=>$pager]);
    }
    public function export()
    {
        $directory=new \App\Services\FinanceDirectoryService();$filters=$directory->filters($this->request->getGet());
        $groups=$directory->groups($this->finance->studentLedger(),$filters);
        $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$sheet=$book->getActiveSheet();$sheet->setTitle('Học phí');
        $sheet->fromArray([['Mã học sinh','Học sinh','Điện thoại phụ huynh','Gói học','Ngày bắt đầu','Đã dùng buổi','Tổng buổi','Còn buổi','Giá gói (VNĐ)','Đã đóng (VNĐ)','Còn thiếu (VNĐ)','Trạng thái','Thu gần nhất','Tiền thu gần nhất (VNĐ)','Hình thức']]);
        $row=2;$methods=['cash'=>'Tiền mặt','bank'=>'Chuyển khoản','card'=>'Thẻ','other'=>'Khác'];
        foreach($groups as $g){foreach($g['packages']?:[null] as $p){
            $latest=$g['latest'];$values=[$g['code'],$g['name'],implode(' · ',$g['phones']),$p['package_name']??'Chưa đăng ký gói',$p['starts_on']??'',isset($p)?(int)$p['used']:'',isset($p)?(int)$p['total_sessions']:'',$p['remaining_sessions']??'',isset($p)?(int)($p['fee_total']??$p['price']):'',isset($p)&&$p['remaining']!==null?(int)$p['paid']:'',isset($p)&&$p['remaining']!==null?max(0,(int)$p['remaining']):'',!$p?'Chưa có gói':($p['remaining']===null?'Chưa có dữ liệu thanh toán':((int)$p['remaining']>0?'Còn nợ':'Đóng đủ')),$latest?substr($latest['occurred_at'],0,10):'',$latest?(int)$latest['amount']:'',$latest?($methods[$latest['method']]??$latest['method']):''];
            foreach($values as $i=>$value){$cell=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i+1).$row;$sheet->setCellValueExplicit($cell,$value,is_int($value)?\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC:\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);}$row++;
        }}
        $sheet->freezePane('C2');$sheet->setAutoFilter('A1:O'.max(1,$row-1));$sheet->getStyle('A1:O1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');$sheet->getStyle('A1:O1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF2456CC');
        foreach(range('A','O') as $column)$sheet->getColumnDimension($column)->setAutoSize(true);
        $sheet->getStyle('I2:K'.max(2,$row-1))->getNumberFormat()->setFormatCode('#,##0');
        $path=tempnam(WRITEPATH.'cache','fee_export_');
        try{(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);$bytes=file_get_contents($path);}finally{if(is_file($path))unlink($path);$book->disconnectWorksheets();}
        return $this->response->download('hoc-phi-'.date('Y-m-d').'.xlsx',$bytes)->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
    public function receivables(): string { return $this->page('finance/receivables',['title'=>'Khoản phải thu','rows'=>$this->finance->receivables()]); }
    public function newReceivable(): string { return $this->page('finance/receivable_form',['title'=>'Tạo khoản phải thu','students'=>$this->finance->students()]); }
    public function saveReceivable()
    {
        try { $id=$this->finance->createReceivable($this->request->getPost(),$this->actor()); return redirect()->to(site_url('admin/receivables'))->with('message','Đã tạo khoản phải thu và ghi sổ.'); }
        catch (DomainException $e) { return redirect()->back()->withInput()->with('error',$e->getMessage()); }
    }
    public function debts(): string { return $this->page('finance/debts',['title'=>'Công nợ học sinh','rows'=>$this->finance->debts()]); }
    public function payments(): string { return $this->page('finance/payments',['title'=>'Phiếu thu','rows'=>$this->finance->receipts(),'students'=>$this->finance->students(),'openReceivables'=>$this->finance->openReceivables()]); }
    public function newPayment(): string
    {
        $studentId=(int)$this->request->getGet('student_id'); $packageId=(int)$this->request->getGet('package_id');
        $data=['title'=>'Ghi nhận đóng tiền','package'=>$this->finance->packageForPayment($studentId,$packageId)];
        return $this->request->isAJAX()?view('finance/_payment_form',$data):$this->page('finance/payment_form',$data);
    }
    public function receive()
    {
        try {
            $afterSave=$this->postText('after_save');
            $scope=$this->postText('payment_scope');
            if(!in_array($scope,['','month','package'],true)) throw new DomainException('Hãy chọn hình thức thu theo tháng hoặc cả khóa.');
            $month=$scope==='package'?'':$this->postText('fee_month');
            if($scope==='month'&&$month==='') throw new DomainException('Hãy chọn tháng học phí.');
            if($month!==''&&!preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/',$month)) throw new DomainException('Hãy chọn tháng học phí hợp lệ.');
            $payment=$this->request->getPost(); $payment['fee_month']=$month;
            $receipt=$this->finance->receive($payment,$this->actor());
            if($this->request->isAJAX()) {
                if($afterSave==='report') {
                    $query=http_build_query(['package'=>(int)$this->postText('package_id'),'month'=>$month,'receipt'=>$receipt]);
                    return $this->response->setJSON(['ok'=>true,'nextModalUrl'=>site_url('admin/finance/students/'.(int)$this->postText('student_id').'/report').'?'.$query,'nextModalTitle'=>'Đã thu tiền · Tạo phiếu thu','csrf'=>['name'=>csrf_token(),'hash'=>csrf_hash()]]);
                }
                return $this->modalResponse();
            }
            $simple=$this->request->getPost('auto_allocate')==='1'; return redirect()->to(site_url($simple?'admin/finance':'admin/payments'))->with('message','Đã ghi nhận thanh toán.');
        }
        catch (DomainException $e) { if($this->request->isAJAX()) return $this->modalResponse($e->getMessage()); return redirect()->back()->withInput()->with('error',$e->getMessage()); }
    }
    public function editReceipt(int $id): string { $data=['receipt'=>$this->finance->receipt($id),'students'=>$this->finance->students()]; return $this->request->isAJAX()?view('finance/_receipt_form',$data):$this->page('finance/receipt_form',$data+['title'=>'Sửa phiếu thu']); }
    public function correctReceipt(int $id)
    {
        try { $this->finance->correctReceipt($id,$this->request->getPost(),$this->actor()); if($this->request->isAJAX()) return $this->modalResponse(); return redirect()->to(site_url('admin/finance'))->with('message','Đã điều chỉnh phiếu thu; lịch sử cũ được giữ lại.'); }
        catch (DomainException $e) { if($this->request->isAJAX()) return $this->modalResponse($e->getMessage()); return redirect()->back()->withInput()->with('error',$e->getMessage()); }
    }
    public function cancelForm(int $id): string { $data=['receipt'=>$this->finance->receipt($id)]; return $this->request->isAJAX()?view('finance/_cancel_receipt',$data):$this->page('finance/cancel_receipt',$data+['title'=>'Xóa phiếu thu']); }
    public function cancelReceipt(int $id)
    {
        try { $this->finance->cancelReceipt($id,$this->postText('reason'),$this->actor()); if($this->request->isAJAX()) return $this->modalResponse(); return redirect()->to(site_url('admin/finance'))->with('message','Đã hủy phiếu thu; lịch sử được giữ lại.'); }
        catch (DomainException $e) { if($this->request->isAJAX()) return $this->modalResponse($e->getMessage()); return redirect()->back()->withInput()->with('error',$e->getMessage()); }
    }
}
