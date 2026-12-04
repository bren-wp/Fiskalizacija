import java.io.*;
import java.nio.file.*;
import java.security.*;
import java.security.cert.CertificateFactory;
import java.util.*;
import javax.xml.XMLConstants;
import javax.xml.crypto.dsig.*;
import javax.xml.crypto.dsig.dom.*;
import javax.xml.crypto.dsig.spec.*;
import javax.xml.parsers.*;
import javax.xml.transform.*;
import javax.xml.transform.dom.DOMSource;
import javax.xml.transform.stream.StreamResult;
import org.w3c.dom.*;

/** Lokalni JSR 105 test, ne simulira CIS i ne uspostavlja mrežnu vezu. */
public class CisSignatureAcceptance {
    static final String DS=XMLSignature.XMLNS;
    static final String CIS="http://www.apis-it.hr/fin/2012/types/f73";
    static final XMLSignatureFactory F=XMLSignatureFactory.getInstance("DOM");
    static Document parse(Path p) throws Exception {
        if(Files.size(p)>2_097_152)throw new IllegalArgumentException("Prevelik XML");
        var b=DocumentBuilderFactory.newInstance();b.setNamespaceAware(true);
        b.setFeature(XMLConstants.FEATURE_SECURE_PROCESSING,true);
        b.setFeature("http://apache.org/xml/features/disallow-doctype-decl",true);
        b.setFeature("http://xml.org/sax/features/external-general-entities",false);
        b.setFeature("http://xml.org/sax/features/external-parameter-entities",false);
        b.setAttribute(XMLConstants.ACCESS_EXTERNAL_DTD,"");b.setAttribute(XMLConstants.ACCESS_EXTERNAL_SCHEMA,"");
        return b.newDocumentBuilder().parse(p.toFile());
    }
    static Element root(Document d) {
        Element r=d.getDocumentElement();
        if(!CIS.equals(r.getNamespaceURI())||!"RacunZahtjev".equals(r.getLocalName())||!"RacunZahtjev".equals(r.getAttribute("Id")))throw new IllegalArgumentException("CIS korijen");
        var nodes=d.getElementsByTagName("*");int ids=0;
        for(int i=0;i<nodes.getLength();i++) {var e=(Element)nodes.item(i);for(String a:List.of("Id","ID","id","xml:id"))if(e.hasAttribute(a))ids++;}
        if(ids!=1)throw new IllegalArgumentException("Višestruki identifikator");return r;
    }
    static boolean verify(Document d,PublicKey key) throws Exception {
        Element r=root(d);var sig=d.getElementsByTagNameNS(DS,"Signature");if(sig.getLength()!=1||sig.item(0).getParentNode()!=r)return false;
        var ctx=new DOMValidateContext(key,sig.item(0));ctx.setProperty("org.jcp.xml.dsig.secureValidation",true);ctx.setIdAttributeNS(r,null,"Id");
        XMLSignature xs=F.unmarshalXMLSignature(ctx);var si=xs.getSignedInfo();
        if(!CanonicalizationMethod.EXCLUSIVE.equals(si.getCanonicalizationMethod().getAlgorithm())||!SignatureMethod.RSA_SHA256.equals(si.getSignatureMethod().getAlgorithm())||si.getReferences().size()!=1)return false;
        Reference ref=si.getReferences().get(0);if(!"#RacunZahtjev".equals(ref.getURI())||!DigestMethod.SHA256.equals(ref.getDigestMethod().getAlgorithm()))return false;
        var t=ref.getTransforms();if(t.size()!=2||!Transform.ENVELOPED.equals(t.get(0).getAlgorithm())||!CanonicalizationMethod.EXCLUSIVE.equals(t.get(1).getAlgorithm()))return false;
        return xs.validate(ctx);
    }
    static void sign(Document d,PrivateKey key) throws Exception {
        Element r=root(d);if(d.getElementsByTagNameNS(DS,"Signature").getLength()!=0)throw new IllegalArgumentException("Već potpisano");
        Reference ref=F.newReference("#RacunZahtjev",F.newDigestMethod(DigestMethod.SHA256,null),List.of(F.newTransform(Transform.ENVELOPED,(TransformParameterSpec)null),F.newTransform(CanonicalizationMethod.EXCLUSIVE,(TransformParameterSpec)null)),null,null);
        var si=F.newSignedInfo(F.newCanonicalizationMethod(CanonicalizationMethod.EXCLUSIVE,(C14NMethodParameterSpec)null),F.newSignatureMethod(SignatureMethod.RSA_SHA256,null),List.of(ref));
        var ctx=new DOMSignContext(key,r);ctx.setDefaultNamespacePrefix("ds");ctx.setIdAttributeNS(r,null,"Id");F.newXMLSignature(si,null).sign(ctx);
    }
    static void check(boolean b,String label) {if(!b)throw new IllegalStateException(label);System.out.println("PASS "+label);}
    static void write(Document d,Path path) throws Exception {
        var factory=TransformerFactory.newInstance();factory.setFeature(XMLConstants.FEATURE_SECURE_PROCESSING,true);factory.setAttribute(XMLConstants.ACCESS_EXTERNAL_DTD,"");factory.setAttribute(XMLConstants.ACCESS_EXTERNAL_STYLESHEET,"");
        factory.newTransformer().transform(new DOMSource(d),new StreamResult(path.toFile()));
    }
    public static void main(String[] args) throws Exception {
        if(args.length==4&&args[0].equals("sign")) {
            String pem=Files.readString(Path.of(args[3]));
            byte[] pkcs8=Base64.getDecoder().decode(pem.replace("-----BEGIN PRIVATE KEY-----","").replace("-----END PRIVATE KEY-----","").replaceAll("\\s+",""));
            var privateKey=KeyFactory.getInstance("RSA").generatePrivate(new java.security.spec.PKCS8EncodedKeySpec(pkcs8));
            var doc=parse(Path.of(args[1]));sign(doc,privateKey);write(doc,Path.of(args[2]));return;
        }
        if(args.length!=3)throw new IllegalArgumentException("self INPUT OUTPUT | verify SIGNED CERT | sign INPUT OUTPUT KEY");
        if(args[0].equals("verify")) {try(var in=Files.newInputStream(Path.of(args[2]))) {var cert=CertificateFactory.getInstance("X.509").generateCertificate(in);check(verify(parse(Path.of(args[1])),cert.getPublicKey()),"PHP XMLDSig independent Java verification");}return;}
        if(!args[0].equals("self"))throw new IllegalArgumentException("Način rada");
        var k=KeyPairGenerator.getInstance("RSA");k.initialize(2048);var pair=k.generateKeyPair();var doc=parse(Path.of(args[1]));sign(doc,pair.getPrivate());
        var factory=TransformerFactory.newInstance();factory.setFeature(XMLConstants.FEATURE_SECURE_PROCESSING,true);factory.setAttribute(XMLConstants.ACCESS_EXTERNAL_DTD,"");factory.setAttribute(XMLConstants.ACCESS_EXTERNAL_STYLESHEET,"");
        factory.newTransformer().transform(new DOMSource(doc),new StreamResult(Path.of(args[2]).toFile()));
        check(verify(parse(Path.of(args[2])),pair.getPublic()),"Java signed CIS request verified after serialization");
        check(!verify(parse(Path.of(args[2])),k.generateKeyPair().getPublic()),"Wrong public key rejected");
        var modified=parse(Path.of(args[2]));modified.getElementsByTagNameNS(CIS,"IznosUkupno").item(0).setTextContent("999.99");check(!verify(modified,pair.getPublic()),"Modified invoice amount rejected");
        var wrapped=parse(Path.of(args[2]));((Element)wrapped.getElementsByTagNameNS(CIS,"Racun").item(0)).setAttribute("Id","RacunZahtjev");boolean rejected=false;try{verify(wrapped,pair.getPublic());}catch(IllegalArgumentException ex){rejected=true;}check(rejected,"Duplicate reference rejected");
    }
}
