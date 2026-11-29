<?php

namespace App\Http\Controllers\Api\Wiki;

use App\Http\Controllers\Controller;
use App\Models\{Carrera, Event, WikiArticle, WikiCategory, WikiTag};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WikiEditorController extends Controller
{
    private function visible(Request $request)
    {
        $user = $request->user();
        return WikiArticle::where('estado', true)->when(!$user->hasRole('admin'), function ($q) use ($user) {
            $q->where(fn ($v) => $v->where('is_published',true)->orWhere('author_id',$user->id));
        });
    }

    public function catalog(Request $request)
    {
        $rows = $this->visible($request)->select('id','slug','title','category_id','author_id','reads','in_review','is_published','updated_at')
            ->with('category:id,name','author:id,name')->orderByDesc('updated_at')->orderByDesc('id')->get();
        return response()->json(['articles'=>$rows,'categories'=>WikiCategory::where('estado',true)->orderBy('name')->get(['id','name']),
            'careers'=>Carrera::where('estado',true)->orderBy('name')->get(['id','name']),
            'events'=>Event::where('estado',true)->orderByDesc('start_date')->get(['id','cicle_name']),
            'user'=>$request->user()->only('id','name'),'admin'=>$request->user()->hasRole('admin')]);
    }

    public function show(Request $request,string $slug)
    {
        $a=$this->visible($request)->with('category:id,name','author:id,name','tags:id,name')->where('slug',$slug)->firstOrFail();
        if ($request->boolean('read') && $a->is_published) {
            DB::table('wiki_articles')->where('id',$a->id)->increment('reads');
            $a->reads++;
        }
        $a->attachments=DB::table('wiki_attachments')->where('article_id',$a->id)->get(['id','name','bytes']);
        return response()->json($a);
    }

    public function download(Request $request,int $id)
    {
        $file=DB::table('wiki_attachments')->where('id',$id)->first();
        abort_unless($file && $this->visible($request)->whereKey($file->article_id)->exists(),404);
        return Storage::disk('local')->download($file->path,$file->name);
    }

    public function save(Request $request,?int $id=null)
    {
        $data=$request->validate([
            'title'=>'required|string|max:255','summary'=>'nullable|string|max:1000','content'=>'required|string|max:100000',
            'category_id'=>['nullable','integer',Rule::exists('wiki_categories','id')->where('estado',true)],
            'carrera_id'=>'nullable|integer|exists:carreras,id','event_id'=>'nullable|integer|exists:events,id',
            'status'=>['required',Rule::in(['draft','review','published'])],
            'labels'=>'sometimes|array|max:30','labels.*'=>'required|string|max:50',
            'attachments'=>'sometimes|array','attachments.*'=>'required|file|extensions:pdf,docx,md,zip|max:25600',
            'removed'=>'sometimes|array','removed.*'=>'integer',
        ]);
        if ($request->hasFile('attachments')) abort_unless(DB::table('fesol_settings')->value('attachments'),422,'Los adjuntos de Wiki están deshabilitados.');
        if ($request->user()->hasAnyRole(['reviewer','editor'])) abort_unless($request->user()->can('wiki_publish'),403);
        $written=[];$obsolete=[];
        try {
            $article=DB::transaction(function () use ($request,$data,$id,&$written,&$obsolete) {
                $a=$id ? WikiArticle::lockForUpdate()->findOrFail($id) : new WikiArticle();
                if ($id) abort_unless($a->author_id===$request->user()->id || $request->user()->hasRole('admin'),403);
                else $a->author_id=$request->user()->id;
                $a->category_id=$data['category_id'] ?? WikiCategory::firstOrCreate(['slug'=>'general'],['name'=>'General'])->id;
                $a->title=$data['title'];
                if (!$id) {
                    $base=Str::limit(Str::slug($a->title) ?: 'articulo',220,'');
                    $a->slug=WikiArticle::where('slug',$base)->exists() ? $base.'-'.Str::uuid() : $base;
                }
                $a->summary=$data['summary']??null;$a->content=$data['content'];
                $a->carrera_id=$data['carrera_id']??null;$a->event_id=$data['event_id']??null;
                $a->is_published=$data['status']==='published';$a->in_review=$data['status']==='review';$a->save();
                $ids=[];
                foreach ($data['labels']??[] as $name) {
                    $slug=Str::slug($name) ?: substr(hash('sha256',$name),0,40);
                    $ids[]=WikiTag::firstOrCreate(['slug'=>Str::limit($slug,60,'')],['name'=>$name])->id;
                }
                $a->tags()->sync(array_unique($ids));
                foreach ($request->file('attachments',[]) as $file) {
                    $path=$file->store('wiki/'.$a->id,'local');abort_if(!$path,500);
                    $written[]=$path;
                    DB::table('wiki_attachments')->insert(['article_id'=>$a->id,'name'=>mb_substr(basename($file->getClientOriginalName()),0,255),'path'=>$path,'bytes'=>$file->getSize()]);
                }
                $remove=DB::table('wiki_attachments')->where('article_id',$a->id)->whereIn('id',$data['removed']??[]);
                $obsolete=$remove->pluck('path')->all();$remove->delete();
                return $a;
            });
        } catch (\Throwable $e) {
            foreach ($written as $path) Storage::disk('local')->delete($path);
            throw $e;
        }
        foreach ($obsolete as $path) Storage::disk('local')->delete($path);
        return response()->json($article->only('id','slug'),$id?200:201);
    }
}
