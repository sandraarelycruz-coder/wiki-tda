<?php
namespace App\Http\Controllers\Api\Proyecto;

use App\Http\Controllers\Controller;
use App\Models\{Project, ProjectFile, Carrera, Event};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\Rule;

class CatalogoProyectoController extends Controller
{
    private function canManage($user, $project): bool
    {
        return $user->hasAnyRole(['admin','coordinador']) ||
            ($user->hasRole('teacher') && ($project->author_id === $user->id || $project->eventSubject?->teacher_id === $user->id));
    }

    public function index(Request $request)
    {
        $projects = Project::where('estado',true)->with(['eventSubject.carrera','eventSubject.event',
            'files'=>fn($q)=>$q->where('estado',true)->select('id','project_id','original_name','file_size_kb')])
            ->withCount(['members'=>fn($q)=>$q->where('estado',true)])->latest()->orderByDesc('id')->get();
        foreach ($projects as $p) $p->editable = $this->canManage($request->user(),$p);
        return response()->json(['projects'=>$projects,'careers'=>Carrera::where('estado',true)->where('visible_fesol',true)->orderBy('name')->get(['id','name']),
            'editions'=>Event::where('estado',true)->orderByDesc('start_date')->get(['id','cicle_name'])]);
    }

    public function save(Request $request, ?int $id=null)
    {
        abort_unless($request->user()->hasAnyRole(['admin','coordinador','teacher']),403);
        if (!$id) abort_unless(DB::table('fesol_settings')->value('registration'),422,'El registro de proyectos está cerrado.');
        $data=$request->validate([
            'title'=>'required|string|max:200','team'=>'required|string|max:150','team_size'=>'required|integer|min:1|max:1000',
            'description'=>'nullable|string|max:10000','repository_url'=>'nullable|url:http,https|max:255',
            'stack'=>'nullable|string|max:500','license'=>'nullable|string|max:50',
            'carrera_id'=>['nullable','integer',Rule::exists('carreras','id')->where('estado',true)->where('visible_fesol',true)],
            'event_id'=>['nullable','integer',Rule::exists('events','id')->where('estado',true)],
            'evaluation'=>'required|boolean','open_source'=>'required|boolean',
            'attachments'=>'sometimes|array','attachments.*'=>'required|file|extensions:pdf,zip,png,jpg,jpeg,md|max:51200',
            'removed'=>'sometimes|array','removed.*'=>'integer',
        ]);
        $paths=[];$obsolete=[];
        try {
            $project=DB::transaction(function () use ($id,$request,$data,&$paths,&$obsolete) {
                $p=$id ? Project::lockForUpdate()->findOrFail($id) : new Project();
                if ($id) abort_unless($this->canManage($request->user(),$p),403);
                else $p->author_id=$request->user()->id;
                $removed=$data['removed']??[];unset($data['attachments'],$data['removed']);
                if (!$id || ($p->status === 'draft' && $request->boolean('evaluation'))) $p->status=$request->boolean('evaluation')?'pending':'draft';
                elseif (!$request->boolean('evaluation') && in_array($p->status,['pending','pendiente','review','in_review','en_revision'],true)) $p->status='draft';
                if (DB::table('fesol_settings')->value('review') && (!$id || $p->status === 'draft')) { $p->status='pending'; $data['evaluation']=true; }
                $p->forceFill($data)->save();
                foreach ($request->file('attachments',[]) as $upload) {
                    $path=$upload->store('projects/'.$p->id.'/files','local');abort_if(!$path,500);
                    $paths[]=$path;
                    $p->files()->create(['file_type'=>'document','original_name'=>mb_substr(basename($upload->getClientOriginalName()),0,255),
                        'extension'=>strtolower($upload->getClientOriginalExtension()),'file_path'=>$path,'file_size_kb'=>(int)ceil($upload->getSize()/1024)]);
                }
                foreach ($p->files()->whereIn('id',$removed)->where('estado',true)->get() as $file) {
                    $file->estado=false;$file->save();$obsolete[]=$file->file_path;
                }
                return $p;
            });
        } catch (\Throwable $e) {foreach($paths as $path) Storage::disk('local')->delete($path);throw $e;}
        foreach($obsolete as $path) Storage::disk('local')->delete($path);
        return response()->json(['id'=>$project->id],$id?200:201);
    }
}
