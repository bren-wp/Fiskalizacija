import java.io.*;
import java.nio.file.*;
import java.security.cert.*;
import javax.xml.parsers.*;
import javax.xml.crypto.dsig.*;
import javax.xml.crypto.dsig.dom.DOMValidateContext;
import org.w3c.dom.*;

public class F2SignatureAcceptance {
 static final String DS="http://www.w3.org/2000/09/xmldsig#", X="http://uri.etsi.org/01903/v1.3.2#";
 static boolean verify(Path path,X509Certificate cert)throws Exception{
  var f=DocumentBuilderFactory.newInstance();f.setNamespaceAware(true);
  f.setFeature("http://apache.org/xml/features/disallow-doctype-decl",true);
  f.setFeature("http://xml.org/sax/features/external-general-entities",false);
  f.setFeature("http://xml.org/sax/features/external-parameter-entities",false);
  f.setAttribute(javax.xml.XMLConstants.ACCESS_EXTERNAL_DTD,"");
  f.setAttribute(javax.xml.XMLConstants.ACCESS_EXTERNAL_SCHEMA,"");
  var d=f.newDocumentBuilder().parse(path.toFile());
  var root=d.getDocumentElement();var sigs=d.getElementsByTagNameNS(DS,"Signature");var props=d.getElementsByTagNameNS(X,"SignedProperties");
  if(sigs.getLength()!=1||props.getLength()!=1||sigs.item(0).getParentNode()!=root)return false;
  var ctx=new DOMValidateContext(cert.getPublicKey(),sigs.item(0));
  ctx.setProperty("org.jcp.xml.dsig.secureValidation",true);
  ctx.setIdAttributeNS(root,root.getNamespaceURI(),"id");
  ctx.setIdAttributeNS((Element)props.item(0),null,"Id");
  var factory=XMLSignatureFactory.getInstance("DOM");
  var sig=factory.unmarshalXMLSignature(ctx);
  var refs=sig.getSignedInfo().getReferences();
  if(refs.size()!=2||!refs.get(0).getURI().equals("#"+root.getAttributeNS(root.getNamespaceURI(),"id"))||!refs.get(1).getURI().equals("#"+((Element)props.item(0)).getAttribute("Id")))return false;
  if(!"http://uri.etsi.org/01903#SignedProperties".equals(refs.get(1).getType()))return false;
  return sig.validate(ctx);
 }
 public static void main(String[] args)throws Exception{
  Path dir=Path.of(args[0]);X509Certificate cert;
  try(var in=Files.newInputStream(dir.resolve("cert.pem"))){cert=(X509Certificate)CertificateFactory.getInstance("X.509").generateCertificate(in);}
  if(!verify(dir.resolve("signed.xml"),cert))throw new AssertionError("Java rejected PHP XAdES XMLDSig");
  for(String name:new String[]{"rejection.xml","fiscal-I.xml","fiscal-U.xml"})if(!verify(dir.resolve(name),cert))throw new AssertionError("Java rejected "+name);
  if(verify(dir.resolve("tampered.xml"),cert)||verify(dir.resolve("properties.xml"),cert))throw new AssertionError("Tampered reference accepted");
  System.out.println("PASS Java independently verifies both PHP XAdES references; body and properties tampering rejected");
 }
}
