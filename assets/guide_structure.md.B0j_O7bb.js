import{_ as a,o as n,c as e,a2 as p}from"./chunks/framework.i3Veluji.js";const u=JSON.parse('{"title":"项目结构","description":"","frontmatter":{},"headers":[],"relativePath":"guide/structure.md","filePath":"guide/structure.md"}'),i={name:"guide/structure.md"};function t(l,s,o,r,c,d){return n(),e("div",null,[...s[0]||(s[0]=[p(`<h1 id="项目结构" tabindex="-1">项目结构 <a class="header-anchor" href="#项目结构" aria-label="Permalink to &quot;项目结构&quot;">​</a></h1><p>包以门面类保持完整公开 API，内部按配置、索引、数据构建、渲染分层，便于维护与扩展。</p><div class="language- vp-adaptive-theme"><button title="Copy Code" class="copy"></button><span class="lang"></span><pre class="shiki shiki-themes github-light github-dark vp-code" tabindex="0"><code><span class="line"><span>config/layui_helper.php      # 默认配置（发布到应用 config/）</span></span>
<span class="line"><span>src/</span></span>
<span class="line"><span>  Service.php                # ThinkPHP 服务入口，合并配置</span></span>
<span class="line"><span>  LayuiTree.php              # LayuiTree 门面，保持完整公开 API</span></span>
<span class="line"><span>  LayuiTable.php             # LayuiTable 门面，保持完整公开 API</span></span>
<span class="line"><span>  Config/ConfigManager.php   # 配置读取、分组与合并（兼容旧版扁平配置）</span></span>
<span class="line"><span>  Support/Html.php           # HTML / JSON 属性转义</span></span>
<span class="line"><span>  Tree/</span></span>
<span class="line"><span>    FieldMap.php             # 字段映射与旧参数别名</span></span>
<span class="line"><span>    TreeIndex.php            # 主键/父级索引与循环安全遍历</span></span>
<span class="line"><span>    LegacyBuilder.php        # getTreeArray / getTreeList / multipleChild</span></span>
<span class="line"><span>    LayuiBuilder.php         # toTree / toTreeTable</span></span>
<span class="line"><span>    HtmlRenderer.php         # menu / nav 公共渲染基类</span></span>
<span class="line"><span>    MenuRenderer.php         # toMenu</span></span>
<span class="line"><span>    NavRenderer.php          # toNav</span></span>
<span class="line"><span>  Table/</span></span>
<span class="line"><span>    ResponseBuilder.php      # response / error 与数据归一化</span></span>
<span class="line"><span>    QueryParser.php          # page / sort / where 请求参数解析</span></span>
<span class="line"><span>    ColumnBuilder.php        # column / columns 列配置</span></span>
<span class="line"><span>    Renderer.php             # render / script</span></span>
<span class="line"><span>tests/</span></span>
<span class="line"><span>  bootstrap.php              # 独立 PSR-4 测试引导</span></span>
<span class="line"><span>  layui_tree_test.php</span></span>
<span class="line"><span>  layui_table_test.php</span></span>
<span class="line"><span>  thinkphp_config_test.php</span></span></code></pre></div><h2 id="设计要点" tabindex="-1">设计要点 <a class="header-anchor" href="#设计要点" aria-label="Permalink to &quot;设计要点&quot;">​</a></h2><ul><li><strong>线性建索引</strong>：<code>TreeIndex</code> 一次扫描建立主键与父级索引，替代原先反复全表扫描的递归查询。</li><li><strong>循环引用安全</strong>：后代、祖先、嵌套树与传统树形构建均对异常循环数据做访问标记防护。</li><li><strong>配置集中管理</strong>：<code>ConfigManager</code> 统一处理 ThinkPHP 配置上下文、分组配置和旧版扁平配置兼容。</li><li><strong>渲染复用</strong>：<code>HtmlRenderer</code> 抽取 <code>menu</code> / <code>nav</code> 共享的容器属性、链接与选中状态逻辑，<code>Support\\Html</code> 统一转义。</li><li><strong>公开属性兼容</strong>：<code>LayuiTree</code> 的 <code>$arr</code>、<code>$pk</code>、<code>$pidname</code>、<code>$title</code>、<code>$nbsp</code>、<code>$childname</code>、<code>$childrenname</code>、<code>$icon</code> 仍可读写，运行时修改会作用于后续构建。</li></ul><h2 id="测试" tabindex="-1">测试 <a class="header-anchor" href="#测试" aria-label="Permalink to &quot;测试&quot;">​</a></h2><div class="language-bash vp-adaptive-theme"><button title="Copy Code" class="copy"></button><span class="lang">bash</span><pre class="shiki shiki-themes github-light github-dark vp-code" tabindex="0"><code><span class="line"><span style="--shiki-light:#6F42C1;--shiki-dark:#B392F0;">composer</span><span style="--shiki-light:#032F62;--shiki-dark:#9ECBFF;"> test</span></span></code></pre></div><p>也可以单独运行：</p><div class="language-bash vp-adaptive-theme"><button title="Copy Code" class="copy"></button><span class="lang">bash</span><pre class="shiki shiki-themes github-light github-dark vp-code" tabindex="0"><code><span class="line"><span style="--shiki-light:#6F42C1;--shiki-dark:#B392F0;">php</span><span style="--shiki-light:#032F62;--shiki-dark:#9ECBFF;"> tests/layui_tree_test.php</span></span>
<span class="line"><span style="--shiki-light:#6F42C1;--shiki-dark:#B392F0;">php</span><span style="--shiki-light:#032F62;--shiki-dark:#9ECBFF;"> tests/layui_table_test.php</span></span>
<span class="line"><span style="--shiki-light:#6F42C1;--shiki-dark:#B392F0;">php</span><span style="--shiki-light:#032F62;--shiki-dark:#9ECBFF;"> tests/thinkphp_config_test.php</span></span></code></pre></div><p><code>tests/bootstrap.php</code> 优先使用 Composer 自动加载，未安装依赖时注册本包 PSR-4 自动加载器，因此树形与表格自测可在无第三方依赖的情况下运行。</p>`,10)])])}const g=a(i,[["render",t]]);export{u as __pageData,g as default};
