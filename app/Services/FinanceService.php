<?php

namespace App\Services;

use DomainException;

class FinanceService
{
    private function transaction(int $actor, callable $work): mixed
    {
        return (new PackageService())->transaction($actor, $work);
    }

    private function next(string $key, string $prefix): string
    {
        $db = db_connect();
        $row = $db->query('SELECT next_value FROM document_sequences WHERE `key`=? FOR UPDATE', [$key])->getRowArray();
        if (! $row) { throw new \RuntimeException('Thiếu bộ cấp số chứng từ.'); }
        $db->table('document_sequences')->where('key', $key)->set('next_value', 'next_value+1', false)->update();
        return $prefix . str_pad((string) $row['next_value'], 7, '0', STR_PAD_LEFT);
    }

    public function students(): array
    {
        return db_connect()->table('students')->select('id,code,full_name AS name')->where('deleted_at', null)->orderBy('full_name')->get()->getResultArray();
    }

    public function packageForPayment(int $studentId,int $packageId): array
    {
        $row=db_connect()->query('SELECT p.*,s.full_name student_name,s.code student_code FROM student_packages p JOIN students s ON s.id=p.student_id WHERE p.id=? AND p.student_id=? AND s.deleted_at IS NULL',[$packageId,$studentId])->getRowArray();
        if(!$row) throw new DomainException('Không tìm thấy gói học thuộc học sinh này.');
        return $row;
    }

    public function overview(): array
    {
        $db = db_connect();
        return [
            'receivables' => $db->query("SELECT COUNT(*) n, COALESCE(SUM(r.total + COALESCE(a.delta,0)),0) total FROM (SELECT r.id, SUM(l.amount) total FROM receivables r JOIN receivable_lines l ON l.receivable_id=r.id WHERE r.state='posted' AND r.deleted_at IS NULL GROUP BY r.id) r LEFT JOIN (SELECT receivable_id,SUM(delta) delta FROM receivable_adjustments GROUP BY receivable_id) a ON a.receivable_id=r.id")->getRowArray(),
            'debts' => $this->debts(),
            'today' => $db->table('cash_transactions')->selectSum('amount')->where('kind', 'receipt')->where('DATE(occurred_at)', date('Y-m-d'))->get()->getRowArray()['amount'] ?? 0,
            'cash' => $db->table('other_cash_entries')->select('direction, SUM(amount) amount')->groupBy('direction')->get()->getResultArray(),
        ];
    }

    public function statistics(string $from,string $to,array $ledger): array
    {
        $from=PackageService::day($from); $to=PackageService::day($to);
        if($from>$to || strtotime($to)-strtotime($from)>731*86400) throw new DomainException('Chọn khoảng ngày hợp lệ, tối đa 2 năm.');
        $db=db_connect();
        // Internal correction/cancellation reversals are not cash refunds.
        $flow=$db->query("SELECT DATE_FORMAT(t.occurred_at,'%Y-%m') month,SUM(CASE WHEN t.kind='receipt' THEN t.amount ELSE 0 END) received,SUM(CASE WHEN t.kind='refund' THEN t.amount ELSE 0 END) refunded FROM cash_transactions t WHERE t.occurred_at>=? AND t.occurred_at<? AND ((t.kind='receipt' AND NOT EXISTS(SELECT 1 FROM cash_transactions x WHERE x.parent_receipt_id=t.id AND x.refund_type IN ('correction','cancellation'))) OR (t.kind='refund' AND COALESCE(t.refund_type,'') NOT IN ('correction','cancellation'))) GROUP BY DATE_FORMAT(t.occurred_at,'%Y-%m') ORDER BY month",[$from,date('Y-m-d',strtotime($to.' +1 day'))])->getResultArray();
        $months=[];for($d=new \DateTimeImmutable(substr($from,0,7).'-01');$d->format('Y-m')<=substr($to,0,7);$d=$d->modify('+1 month')) $months[$d->format('Y-m')]=['month'=>$d->format('Y-m'),'received'=>0,'refunded'=>0];
        foreach($flow as $row) $months[$row['month']]=$row;
        $invoices=$this->receivables();$due=0;$allocated=0;$overdue=0;$debtStudents=[];
        foreach($invoices as $r){if($r['state']!=='posted')continue;$amount=(int)$r['total'];$paid=(int)$r['allocated'];$balance=max(0,$amount-$paid);$due+=$amount;$allocated+=$paid;if($balance>0){$debtStudents[(int)$r['student_id']]=true;if($r['due_on']<date('Y-m-d'))$overdue+=$balance;}}
        $groups=[];$packageCount=0;$unknownValue=0;
        foreach($ledger as $r){$sid=(int)$r['student_id'];if(!isset($groups[$sid]))$groups[$sid]=['packages'=>0,'unknown'=>false];if(!$r['package_id'])continue;$groups[$sid]['packages']++;$packageCount++;if($r['remaining']===null){$groups[$sid]['unknown']=true;$unknownValue+=(int)$r['price'];}}
        $paidCount=0;$unknownCount=0;$noPackage=0;
        foreach($groups as $sid=>$g){if(!$g['packages']){$noPackage++;continue;}if($g['unknown'])$unknownCount++;if(!$g['unknown'] && !isset($debtStudents[$sid]))$paidCount++;}
        $today=date('Y-m-d');
        $projection=$db->query("SELECT COUNT(*) covered,COALESCE(SUM(p.price),0) amount FROM students s JOIN student_packages p ON p.student_id=s.id AND p.starts_on<=? WHERE s.deleted_at IS NULL AND s.status='active' AND NOT EXISTS(SELECT 1 FROM student_packages newer WHERE newer.student_id=p.student_id AND newer.starts_on<=? AND (newer.starts_on>p.starts_on OR (newer.starts_on=p.starts_on AND newer.id>p.id)))",[$today,$today])->getRowArray();
        $active=$db->table('students')->where(['deleted_at'=>null,'status'=>'active'])->countAllResults();
        return ['projection_amount'=>(int)$projection['amount'],'projection_students'=>(int)$projection['covered'],'projection_missing'=>max(0,$active-(int)$projection['covered']),'from'=>$from,'to'=>$to,'months'=>array_values($months),'received'=>array_sum(array_map(static fn($r)=>(int)$r['received'],$flow)),'refunded'=>array_sum(array_map(static fn($r)=>(int)$r['refunded'],$flow)), 'due'=>$due,'allocated'=>$allocated,'balance'=>max(0,$due-$allocated),'overdue'=>$overdue,'students'=>count($groups),'packages'=>$packageCount,'paid_count'=>$paidCount,'debt_count'=>count($debtStudents),'unknown_count'=>$unknownCount,'unknown_value'=>$unknownValue,'no_package'=>$noPackage,'active_students'=>$active];
    }

    public function debts(): array
    {
        return db_connect()->query("SELECT s.id student_id,s.code,s.full_name name,COALESCE(SUM(t.due),0) due,COALESCE(SUM(t.allocated),0) allocated,COALESCE(SUM(t.due-t.allocated),0) balance FROM students s JOIN (SELECT r.id,r.student_id,SUM(l.amount)+COALESCE(a.delta,0) due,COALESCE(p.allocated,0) allocated FROM receivables r JOIN receivable_lines l ON l.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(delta) delta FROM receivable_adjustments GROUP BY receivable_id) a ON a.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(amount_delta) allocated FROM payment_allocations GROUP BY receivable_id) p ON p.receivable_id=r.id WHERE r.state='posted' AND r.deleted_at IS NULL GROUP BY r.id) t ON t.student_id=s.id AND t.due>t.allocated WHERE s.deleted_at IS NULL GROUP BY s.id,s.code,s.full_name ORDER BY balance DESC,s.full_name")->getResultArray();
    }

    public function studentLedger(): array
    {
        return db_connect()->query("SELECT s.id student_id,s.code,s.full_name student_name,p.id package_id,p.name package_name,p.price,p.state,p.starts_on,p.total_sessions,COALESCE(pe.used,0) used,COALESCE(pay.paid,0) paid,COALESCE(bt.total+COALESCE(adj.delta,0),p.price) fee_total,CASE WHEN p.id IS NULL THEN NULL WHEN bill.id IS NULL AND p.price<>0 THEN NULL ELSE COALESCE(bt.total+COALESCE(adj.delta,0),p.price)-COALESCE(pay.paid,0) END remaining,bill.document_no,bill.due_on FROM students s LEFT JOIN student_packages p ON p.student_id=s.id LEFT JOIN (SELECT student_package_id,SUM(delta) used FROM package_entries GROUP BY student_package_id) pe ON pe.student_package_id=p.id LEFT JOIN (SELECT rl.student_package_id,SUM(pa.amount_delta) paid FROM receivable_lines rl JOIN payment_allocations pa ON pa.receivable_id=rl.receivable_id WHERE rl.student_package_id IS NOT NULL GROUP BY rl.student_package_id) pay ON pay.student_package_id=p.id LEFT JOIN (SELECT student_package_id,MIN(receivable_id) receivable_id FROM receivable_lines WHERE student_package_id IS NOT NULL GROUP BY student_package_id) x ON x.student_package_id=p.id LEFT JOIN receivables bill ON bill.id=x.receivable_id AND bill.state='posted' AND bill.deleted_at IS NULL LEFT JOIN(SELECT receivable_id,SUM(amount) total FROM receivable_lines GROUP BY receivable_id) bt ON bt.receivable_id=bill.id LEFT JOIN(SELECT receivable_id,SUM(delta) delta FROM receivable_adjustments GROUP BY receivable_id) adj ON adj.receivable_id=bill.id WHERE s.deleted_at IS NULL ORDER BY s.full_name,p.id DESC")->getResultArray();
    }

    public function receivables(): array
    {
        return db_connect()->query("SELECT r.*,s.full_name student_name,s.code student_code, SUM(l.amount)+COALESCE(a.delta,0) total,COALESCE(p.allocated,0) allocated FROM receivables r JOIN students s ON s.id=r.student_id JOIN receivable_lines l ON l.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(delta) delta FROM receivable_adjustments GROUP BY receivable_id) a ON a.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(amount_delta) allocated FROM payment_allocations GROUP BY receivable_id) p ON p.receivable_id=r.id WHERE r.deleted_at IS NULL GROUP BY r.id ORDER BY r.id DESC")->getResultArray();
    }

    public function openReceivables(): array
    {
        return db_connect()->query("SELECT r.id,r.student_id,r.document_no,r.due_on,s.full_name student_name,SUM(l.amount)+COALESCE(a.delta,0)-COALESCE(p.allocated,0) balance FROM receivables r JOIN students s ON s.id=r.student_id JOIN receivable_lines l ON l.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(delta) delta FROM receivable_adjustments GROUP BY receivable_id) a ON a.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(amount_delta) allocated FROM payment_allocations GROUP BY receivable_id) p ON p.receivable_id=r.id WHERE r.state='posted' AND r.deleted_at IS NULL GROUP BY r.id HAVING balance>0 ORDER BY r.due_on,r.id")->getResultArray();
    }

    public function createReceivable(array $in, int $actor): int
    {
        return $this->transaction($actor, function () use ($in, $actor) {
            $db = db_connect();
            $student = PackageService::integer($in['student_id'] ?? null, 1, PHP_INT_MAX);
            if (! $db->table('students')->where(['id'=>$student,'deleted_at'=>null])->countAllResults()) { throw new DomainException('Không tìm thấy học sinh.'); }
            $amount = PackageService::integer($in['amount'] ?? null, 0, 999999999999);
            if ($amount < 1) { throw new DomainException('Số tiền phải lớn hơn 0.'); }
            $desc = trim((string) ($in['description'] ?? ''));
            if ($desc === '' || mb_strlen($desc)>250) { throw new DomainException('Nhập nội dung khoản thu (tối đa 250 ký tự).'); }
            $date = PackageService::day($in['due_on'] ?? null);
            $now=gmdate('Y-m-d H:i:s');
            $db->table('receivables')->insert(['student_id'=>$student,'document_no'=>$this->next('PTT','PTT'),'generation_key'=>'manual:'.bin2hex(random_bytes(16)),'due_on'=>$date,'state'=>'posted','snapshot'=>json_encode(['description'=>$desc],JSON_UNESCAPED_UNICODE),'created_at'=>$now,'created_by'=>$actor,'posted_at'=>$now,'posted_by'=>$actor]);
            $id=(int)$db->insertID();
            $db->table('receivable_lines')->insert(['receivable_id'=>$id,'description'=>$desc,'method'=>'manual','quantity'=>1,'unit_price'=>$amount,'amount'=>$amount,'calculation_snapshot'=>'{}','created_at'=>$now]);
            (new AuditService())->record($actor,'finance.receivable.created','receivables',$id,null,['student_id'=>$student,'amount'=>$amount,'description'=>$desc,'due_on'=>$date]);
            return $id;
        });
    }

    public function receive(array $in, int $actor): int
    {
        return $this->transaction($actor, function () use ($in,$actor) {
            $db=db_connect(); $student=PackageService::integer($in['student_id']??null,1,PHP_INT_MAX); $amount=PackageService::integer($in['amount']??null,1,999999999999);
            if (! $db->table('students')->where(['id'=>$student,'deleted_at'=>null])->countAllResults()) { throw new DomainException('Không tìm thấy học sinh.'); }
            $method=$in['method']??'cash'; if (! in_array($method,['cash','bank','card','other'],true)) { throw new DomainException('Phương thức thu không hợp lệ.'); }
            $date=PackageService::day($in['occurred_on']??null); $now=gmdate('Y-m-d H:i:s'); $key=bin2hex(random_bytes(16));
            $month=$in['fee_month']??'';
            if(!is_string($month)||($month!==''&&!preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/',$month))) throw new DomainException('Tháng học phí không hợp lệ.');
            $snapshot=$month!==''?json_encode(['fee_month'=>$month],JSON_THROW_ON_ERROR):'{}';
            $db->table('cash_transactions')->insert(['student_id'=>$student,'receipt_no'=>$this->next('PT','PT'),'kind'=>'receipt','amount'=>$amount,'method'=>$method,'occurred_at'=>$date.' '.gmdate('H:i:s'),'reference'=>trim((string)($in['reference']??''))?:null,'payer_name'=>trim((string)($in['payer_name']??''))?:null,'receipt_snapshot'=>$snapshot,'request_key'=>$key,'created_at'=>$now,'created_by'=>$actor]);
            $id=(int)$db->insertID();
            $targets=$in['receivable_id']??[]; $values=$in['allocation']??[];
            if (($in['auto_allocate'] ?? '') === '1') {
                $packageId = PackageService::integer($in['package_id'] ?? null, 1, PHP_INT_MAX);
                $package = $db->query('SELECT * FROM student_packages WHERE id=? AND student_id=? FOR UPDATE', [$packageId,$student])->getRowArray();
                if (! $package) { throw new DomainException('Không tìm thấy gói học của học sinh này.'); }
                $hasInvoice = $db->table('receivable_lines')->where('student_package_id',$packageId)->countAllResults();
                if (! $hasInvoice && (int)$package['price'] > 0) {
                    $seq=$this->next('PTT','PTT'); $now=gmdate('Y-m-d H:i:s');
                    $db->table('receivables')->insert(['student_id'=>$student,'document_no'=>$seq,'generation_key'=>'student-package:'.$packageId,'due_on'=>$package['starts_on'],'state'=>'posted','snapshot'=>json_encode(['package_id'=>$packageId,'package_name'=>$package['name'],'price'=>(int)$package['price']],JSON_UNESCAPED_UNICODE),'created_at'=>$now,'created_by'=>$actor,'posted_at'=>$now,'posted_by'=>$actor]);
                    $receivable=(int)$db->insertID();
                    $db->table('receivable_lines')->insert(['receivable_id'=>$receivable,'student_package_id'=>$packageId,'description'=>'Gói học · '.$package['name'],'method'=>'package','quantity'=>1,'unit_price'=>$package['price'],'amount'=>$package['price'],'calculation_snapshot'=>json_encode(['student_package_id'=>$packageId],JSON_UNESCAPED_UNICODE),'created_at'=>$now]);
                    (new AuditService())->record($actor,'finance.receivable.package_initialized','receivables',$receivable,null,['student_id'=>$student,'student_package_id'=>$packageId,'amount'=>$package['price']]);
                }
                $openRows = $db->query("SELECT r.id,SUM(l.amount)+COALESCE(a.delta,0)-COALESCE(p.allocated,0) balance FROM receivables r JOIN receivable_lines l ON l.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(delta) delta FROM receivable_adjustments GROUP BY receivable_id) a ON a.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(amount_delta) allocated FROM payment_allocations GROUP BY receivable_id) p ON p.receivable_id=r.id WHERE r.student_id=? AND r.state='posted' AND r.deleted_at IS NULL GROUP BY r.id HAVING balance>0 ORDER BY r.due_on,r.id FOR UPDATE",[$student])->getResultArray();
                $targets=[]; $values=[]; $leftToApply=$amount;
                foreach ($openRows as $row) { $targets[]=$row['id']; $allocated=min($leftToApply,(int)$row['balance']); $values[]=$allocated; $leftToApply-=$allocated; }
            }
            if (! is_array($targets)||!is_array($values)) { throw new DomainException('Phân bổ không hợp lệ.'); }
            $left=$amount;
            foreach ($targets as $i=>$target) { $alloc=PackageService::integer($values[$i]??0,0,999999999999); if (!$alloc) continue;
                $r=$db->query("SELECT r.id,r.student_id,r.state,SUM(l.amount)+COALESCE(a.delta,0) due,COALESCE(p.allocated,0) allocated FROM receivables r JOIN receivable_lines l ON l.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(delta) delta FROM receivable_adjustments GROUP BY receivable_id) a ON a.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(amount_delta) allocated FROM payment_allocations GROUP BY receivable_id) p ON p.receivable_id=r.id WHERE r.id=? AND r.deleted_at IS NULL GROUP BY r.id FOR UPDATE",[(int)$target])->getRowArray();
                if (!$r || (int)$r['student_id']!==$student || $r['state']!=='posted' || $alloc>(int)$r['due']-(int)$r['allocated'] || $alloc>$left) { throw new DomainException('Khoản phân bổ vượt công nợ còn lại hoặc không thuộc học sinh này.'); }
                $db->table('payment_allocations')->insert(['receipt_id'=>$id,'receivable_id'=>$r['id'],'amount_delta'=>$alloc,'allocation_key'=>$key.':'.$r['id'],'created_at'=>$now,'created_by'=>$actor]); $left-=$alloc;
            }
            (new AuditService())->record($actor,'finance.receipt.created','cash_transactions',$id,null,['student_id'=>$student,'amount'=>$amount,'unallocated'=>$left]); return $id;
        });
    }

    public function recordCash(array $in,int $actor): int
    {
        return $this->transaction($actor,function()use($in,$actor){$db=db_connect();$cat=PackageService::integer($in['category_id']??null,1,PHP_INT_MAX);$amount=PackageService::integer($in['amount']??null,1,999999999999);$category=$db->table('cash_categories')->where(['id'=>$cat,'active'=>1])->get()->getRowArray();if(!$category)throw new DomainException('Danh mục thu chi không hợp lệ.');$desc=trim((string)($in['description']??''));if($desc===''||mb_strlen($desc)>1000)throw new DomainException('Nội dung thu chi bắt buộc, tối đa 1.000 ký tự.');$date=PackageService::day($in['occurred_on']??null);$method=$in['method']??'cash';if(!in_array($method,['cash','bank','card','other'],true))throw new DomainException('Phương thức thu chi không hợp lệ.');$now=gmdate('Y-m-d H:i:s');$db->table('other_cash_entries')->insert(['category_id'=>$cat,'amount'=>$amount,'direction'=>$category['direction'],'occurred_at'=>$date.' '.gmdate('H:i:s'),'method'=>$method,'description'=>$desc,'reference'=>trim((string)($in['reference']??''))?:null,'created_at'=>$now,'created_by'=>$actor]);$id=(int)$db->insertID();(new AuditService())->record($actor,'finance.cashbook.created','other_cash_entries',$id,null,['amount'=>$amount,'direction'=>$category['direction'],'description'=>$desc]);return $id;});
    }

    public function categories(): array { return db_connect()->table('cash_categories')->where('active',1)->orderBy('direction')->orderBy('name')->get()->getResultArray(); }
    public function cashbook(): array { return db_connect()->query('SELECT e.*,c.name category_name FROM other_cash_entries e JOIN cash_categories c ON c.id=e.category_id ORDER BY e.occurred_at DESC,e.id DESC LIMIT 500')->getResultArray(); }
    public function receipts(): array { return db_connect()->query("SELECT t.*,s.full_name student_name,s.code student_code,COALESCE(a.allocated,0) allocated,COALESCE(f.refunded,0) refunded FROM cash_transactions t LEFT JOIN (SELECT parent_receipt_id,SUM(amount) refunded FROM cash_transactions WHERE kind='refund' GROUP BY parent_receipt_id) f ON f.parent_receipt_id=t.id JOIN students s ON s.id=t.student_id LEFT JOIN (SELECT receipt_id,SUM(amount_delta) allocated FROM payment_allocations GROUP BY receipt_id) a ON a.receipt_id=t.id WHERE t.kind='receipt' AND NOT EXISTS (SELECT 1 FROM cash_transactions x WHERE x.parent_receipt_id=t.id AND x.refund_type IN ('correction','cancellation')) ORDER BY t.id DESC LIMIT 500")->getResultArray(); }

    public function receipt(int $id): array
    {
        $row=db_connect()->query("SELECT t.*,s.full_name student_name,s.code student_code FROM cash_transactions t JOIN students s ON s.id=t.student_id WHERE t.id=? AND t.kind='receipt'",[$id])->getRowArray();
        if(!$row) throw new DomainException('Không tìm thấy phiếu thu.');
        return $row;
    }

    public function correctReceipt(int $id,array $in,int $actor): void
    {
        $this->transaction($actor,function()use($id,$in,$actor){
            $db=db_connect(); $old=$db->query("SELECT * FROM cash_transactions WHERE id=? AND kind='receipt' FOR UPDATE",[$id])->getRowArray();
            if(!$old) throw new DomainException('Không tìm thấy phiếu thu.');
            if($db->table('cash_transactions')->where(['parent_receipt_id'=>$id,'refund_type'=>'refund'])->countAllResults()) throw new DomainException('Phiếu đã có hoàn tiền thực tế, không được sửa/xóa. Hãy dùng điều chỉnh học phí và số dư.');
            if($db->table('cash_transactions')->where('parent_receipt_id',$id)->whereIn('refund_type',['correction','cancellation'])->countAllResults()) throw new DomainException('Phiếu này đã được sửa hoặc hủy trước đó.');
            $reason=PackageService::reason($in['reason']??null); $replacement=PackageService::integer($in['amount']??null,0,999999999999); $date=PackageService::day($in['occurred_on']??null);
            $replacementStudent=PackageService::integer($in['student_id']??$old['student_id'],1,PHP_INT_MAX);
            if(!$db->table('students')->where(['id'=>$replacementStudent,'deleted_at'=>null])->countAllResults()) throw new DomainException('Học sinh nhận khoản thu không hợp lệ.');
            $method=$in['method']??$old['method']; if(!in_array($method,['cash','bank','card','other'],true)) throw new DomainException('Phương thức thu không hợp lệ.');
            $now=gmdate('Y-m-d H:i:s'); $operation=bin2hex(random_bytes(16));
            $db->table('cash_transactions')->insert(['student_id'=>$old['student_id'],'receipt_no'=>$this->next('PT','PT'),'kind'=>'refund','amount'=>$old['amount'],'method'=>$old['method'],'occurred_at'=>$date.' '.gmdate('H:i:s'),'parent_receipt_id'=>$id,'refund_type'=>$replacement===0?'cancellation':'correction','reference'=>$old['reference'],'payer_name'=>$old['payer_name'],'reason'=>$reason,'receipt_snapshot'=>'{}','request_key'=>$operation,'created_at'=>$now,'created_by'=>$actor]);
            $refundId=(int)$db->insertID();
            $allocations=$db->query('SELECT a.id,a.receivable_id,a.amount_delta,COALESCE(SUM(r.amount_delta),0) reversed FROM payment_allocations a LEFT JOIN payment_allocations r ON r.reverses_allocation_id=a.id WHERE a.receipt_id=? AND a.amount_delta>0 GROUP BY a.id,a.receivable_id,a.amount_delta FOR UPDATE',[$id])->getResultArray();
            foreach($allocations as $allocation){$remaining=(int)$allocation['amount_delta']+(int)$allocation['reversed'];if($remaining<=0)continue;$db->table('payment_allocations')->insert(['receipt_id'=>$id,'receivable_id'=>$allocation['receivable_id'],'amount_delta'=>-$remaining,'reverses_allocation_id'=>$allocation['id'],'allocation_key'=>'correction:'.$operation.':'.$allocation['id'],'reason'=>$reason,'created_at'=>$now,'created_by'=>$actor]);}
            (new AuditService())->record($actor,'finance.receipt.reversed','cash_transactions',$refundId,$old,['replacement_amount'=>$replacement,'reason'=>$reason],$reason);
            if($replacement===0)return;
            $key=bin2hex(random_bytes(16));
            $db->table('cash_transactions')->insert(['student_id'=>$replacementStudent,'receipt_no'=>$this->next('PT','PT'),'kind'=>'receipt','amount'=>$replacement,'method'=>$method,'occurred_at'=>$date.' '.gmdate('H:i:s'),'reference'=>$old['reference'],'payer_name'=>$old['payer_name'],'receipt_snapshot'=>'{}','request_key'=>$key,'created_at'=>$now,'created_by'=>$actor]);
            $newId=(int)$db->insertID();$openRows=$db->query("SELECT r.id,SUM(l.amount)+COALESCE(a.delta,0)-COALESCE(p.allocated,0) balance FROM receivables r JOIN receivable_lines l ON l.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(delta) delta FROM receivable_adjustments GROUP BY receivable_id) a ON a.receivable_id=r.id LEFT JOIN (SELECT receivable_id,SUM(amount_delta) allocated FROM payment_allocations GROUP BY receivable_id) p ON p.receivable_id=r.id WHERE r.student_id=? AND r.state='posted' AND r.deleted_at IS NULL GROUP BY r.id HAVING balance>0 ORDER BY r.due_on,r.id",[$replacementStudent])->getResultArray();
            $left=$replacement;foreach($openRows as $row){if($left<=0)break;$take=min($left,(int)$row['balance']);$db->table('payment_allocations')->insert(['receipt_id'=>$newId,'receivable_id'=>$row['id'],'amount_delta'=>$take,'allocation_key'=>$key.':'.$row['id'],'created_at'=>$now,'created_by'=>$actor]);$left-=$take;}
            (new AuditService())->record($actor,'finance.receipt.corrected','cash_transactions',$newId,null,['replaces_receipt_id'=>$id,'amount'=>$replacement,'student_id'=>$replacementStudent],$reason);
        });
    }

    public function cancelReceipt(int $id, string $reason, int $actor): void
    {
        $receipt = $this->receipt($id);
        $this->correctReceipt($id, [
            'student_id' => $receipt['student_id'], 'amount' => 0,
            'occurred_on' => date('Y-m-d'), 'method' => $receipt['method'], 'reason' => $reason,
        ], $actor);
    }
}
